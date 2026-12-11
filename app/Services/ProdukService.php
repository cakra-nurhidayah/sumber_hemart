<?php

namespace App\Services;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\Varian;
use App\Support\Sku;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Simpan produk + varian + satuan + barcode dalam satu transaksi (B1–B3, C1).
 * Stok dan harga_beli TIDAK disentuh di sini (StokService / barang masuk).
 * Varian/satuan tersimpan tidak pernah dihapus, hanya aktif = 0 (riwayat penjualan merujuknya).
 */
class ProdukService
{
    public function simpan(array $data, ?UploadedFile $foto = null, ?Produk $produk = null): Produk
    {
        $fotoBaru = $foto?->store('produk', 'public'); // nama file acak dari Laravel
        $fotoLama = null;

        try {
            $produk = DB::transaction(function () use ($data, $produk, $fotoBaru, &$fotoLama) {
                $produk ??= new Produk(['aktif' => true]);
                $produk->fill([
                    'nama' => $data['nama'],
                    'merek' => $data['merek'] ?? null,
                    'kategori_id' => $data['kategori_id'],
                ]);
                if (array_key_exists('aktif', $data)) {
                    $produk->aktif = (bool) $data['aktif'];
                }

                if ($fotoBaru || ! empty($data['hapus_foto'])) {
                    $fotoLama = $produk->foto;
                    $produk->foto = $fotoBaru;
                }
                $produk->save();

                $namaKategori = Kategori::whereKey($data['kategori_id'])->value('nama');
                $tersimpan = $produk->varian()->with('satuan.barcode')->get()->keyBy('id');
                $skuDipesan = [];

                foreach ($data['varian'] as $dataVarian) {
                    $varian = isset($dataVarian['id']) ? $tersimpan->get((int) $dataVarian['id']) : new Varian(['produk_id' => $produk->id]);

                    $sku = $dataVarian['sku'] ?? null;
                    if (! $sku) {
                        $sku = $varian->sku ?: Sku::buat($namaKategori, $skuDipesan);
                    }
                    $skuDipesan[$sku] = true;

                    $varian->fill([
                        'sku' => $sku,
                        'ukuran' => $dataVarian['ukuran'] ?? null,
                        'stok_minimum' => (int) ($dataVarian['stok_minimum'] ?? 0),
                        'berat_gram' => $dataVarian['berat_gram'] ?? null,
                        'aktif' => (bool) ($dataVarian['aktif'] ?? true),
                    ])->save();

                    foreach ($dataVarian['satuan'] as $dataSatuan) {
                        $this->simpanSatuan($varian, $dataSatuan);
                    }
                }

                return $produk;
            });
        } catch (\Throwable $e) {
            if ($fotoBaru) {
                Storage::disk('public')->delete($fotoBaru); // transaksi gagal → jangan tinggalkan file yatim
            }
            throw $e;
        }

        // File lama dihapus setelah commit, supaya kalau transaksi gagal foto lama masih ada.
        if ($fotoLama && $fotoLama !== $produk->foto) {
            Storage::disk('public')->delete($fotoLama);
        }

        return $produk;
    }

    private function simpanSatuan(Varian $varian, array $data): void
    {
        $satuan = isset($data['id'])
            ? $varian->satuan->firstWhere('id', (int) $data['id'])
            : new Satuan(['varian_id' => $varian->id]);

        $satuan->fill([
            'nama' => $data['nama'],
            'isi' => $data['nama'] === 'eceran' ? 1 : (int) $data['isi'],
            'harga' => (int) $data['harga'],
            'utama' => (bool) $data['utama'],
            'aktif' => (bool) ($data['aktif'] ?? true),
        ])->save();

        // Form hanya menampilkan satu kode per satuan (kode pertama). Kode lain hasil impor tidak disentuh.
        $kodeBaru = $data['barcode'] ?? null;
        $barcodePertama = $satuan->relationLoaded('barcode') ? $satuan->barcode->sortBy('id')->first() : null;

        if ($barcodePertama && $barcodePertama->kode === $kodeBaru) {
            return;
        }
        if ($barcodePertama && ! $kodeBaru) {
            $barcodePertama->delete();
        } elseif ($barcodePertama) {
            $barcodePertama->update(['kode' => $kodeBaru]);
        } elseif ($kodeBaru) {
            $satuan->barcode()->create(['kode' => $kodeBaru]);
        }
    }
}
