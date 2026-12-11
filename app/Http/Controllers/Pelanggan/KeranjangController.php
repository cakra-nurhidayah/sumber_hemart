<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Support\Keranjang;
use App\Support\Toko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Keranjang (F3) di session; tamu juga boleh. Harga TIDAK pernah diterima dari klien.
 * Stok dicek saat tambah (dijumlah lintas satuan varian yang sama) dan dicek ulang saat checkout.
 */
class KeranjangController extends Controller
{
    public function index(): View
    {
        ['baris' => $baris, 'dibuang' => $dibuang] = Keranjang::baris();
        if ($dibuang > 0) {
            session()->now('status', $dibuang.' barang dihapus dari keranjang karena sudah tidak dijual.');
        }

        return view('pelanggan.keranjang', [
            'baris' => $baris,
            'pengaturan' => Toko::pengaturan(),
            'ikonKategori' => Kategori::pluck('ikon', 'id')->filter()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'satuan_id' => ['required', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:9999'],
        ], ['satuan_id.required' => 'Pilih satuan dulu.', 'jumlah.min' => 'Jumlah minimal 1.']);

        $satuan = Keranjang::querySatuan()->find($data['satuan_id']);
        if (! $satuan) {
            return back()->withErrors(['satuan_id' => 'Produk ini sudah tidak dijual.']);
        }

        $isi = Keranjang::isi();
        if (! isset($isi[$satuan->id]) && count($isi) >= Keranjang::MAKS_BARIS) {
            return back()->withErrors(['satuan_id' => 'Keranjang penuh (maks '.Keranjang::MAKS_BARIS.' jenis barang).']);
        }

        $jumlahBaru = ($isi[$satuan->id] ?? 0) + $data['jumlah'];

        // Stok varian terpakai oleh baris lain (mis. Pcs + Dus dari varian yang sama)
        $lain = Keranjang::querySatuan()->whereIn('id', array_keys($isi))->where('varian_id', $satuan->varian_id)
            ->where('id', '!=', $satuan->id)->get(['id', 'isi', 'varian_id'])
            ->sum(fn ($s) => $isi[$s->id] * $s->isi);
        if ($lain + $jumlahBaru * $satuan->isi > $satuan->varian->stok) {
            $sisa = intdiv(max(0, $satuan->varian->stok - $lain - ($isi[$satuan->id] ?? 0) * $satuan->isi), $satuan->isi);

            return back()->withInput()->withErrors(['jumlah' => $sisa > 0
                ? "Stok tidak cukup. Masih bisa ditambah {$sisa} {$satuan->nama}."
                : 'Stok tidak cukup untuk ditambah lagi.']);
        }

        Keranjang::simpan($satuan->id, $jumlahBaru);

        return back()->with('status', $data['jumlah'].' '.$satuan->nama.' '.$satuan->varian->produk->nama.' masuk keranjang.');
    }

    /** Ubah jumlah dari halaman keranjang (fetch). Kelebihan stok ditandai di halaman dan ditolak saat checkout. */
    public function update(Request $request, int $satuan): JsonResponse
    {
        $data = $request->validate(['jumlah' => ['required', 'integer', 'min:1', 'max:9999']]);
        abort_unless(array_key_exists($satuan, Keranjang::isi()), 404);
        Keranjang::simpan($satuan, $data['jumlah']);

        return response()->json(['jumlah_baris' => Keranjang::jumlahBaris()]);
    }

    public function destroy(int $satuan): JsonResponse
    {
        Keranjang::simpan($satuan, 0);

        return response()->json(['jumlah_baris' => Keranjang::jumlahBaris()]);
    }
}
