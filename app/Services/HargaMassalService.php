<?php

namespace App\Services;

use App\Models\Satuan;
use App\Support\BacaCsv;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Ubah harga jual massal lewat CSV (P1): unduh daftar harga → ubah kolom `harga` di Excel → unggah → pratinjau → simpan.
 * Baris dicocokkan lewat SKU + nama satuan. Yang berubah HANYA satuan.harga; nama, stok, dan harga beli tidak disentuh.
 * Transaksi lama aman karena harga di-snapshot di penjualan_detail.
 */
class HargaMassalService
{
    public const KOLOM = ['sku', 'nama_produk', 'ukuran', 'satuan', 'isi', 'harga'];

    public const KOLOM_WAJIB = ['sku', 'satuan', 'harga'];

    public const MAKS_BARIS = 10000;

    public const HARGA_MAKS = 100000000; // sama dengan ProdukRequest

    /** Perubahan sebesar ini (naik atau turun, persen) diberi peringatan: biasanya kurang/lebih satu nol. */
    private const PERSEN_JANGGAL = 50;

    /**
     * Baca + cocokkan dengan database, tanpa menyimpan apa pun.
     * Status baris: berubah | tetap | bermasalah (lihat `alasan`). `peringatan` tidak memblokir.
     *
     * @return array{baris: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     *
     * @throws RuntimeException
     */
    public function periksa(string $path, string $namaFile): array
    {
        $baris = BacaCsv::baca($path, self::KOLOM, self::KOLOM_WAJIB, self::MAKS_BARIS);
        $satuan = $this->satuanMenurutKunci(array_filter(array_column($baris, 'sku')));

        $sudahAda = [];
        foreach ($baris as &$b) {
            $kunci = $this->kunci((string) $b['sku'], (string) $b['satuan']);
            $s = $satuan[$kunci] ?? null;
            $harga = BacaCsv::angka($b['harga']);

            $alasan = match (true) {
                $b['sku'] === null => 'SKU kosong',
                $b['satuan'] === null => 'Satuan kosong',
                $s === null => 'SKU + satuan tidak ditemukan',
                isset($sudahAda[$kunci]) => 'SKU + satuan ini sudah ada di baris '.$sudahAda[$kunci],
                $harga === null => 'Harga kosong',
                $harga === false => 'Harga bukan angka yang jelas',
                $harga < 1 || $harga > self::HARGA_MAKS => 'Harga harus Rp 1 sampai Rp '.number_format(self::HARGA_MAKS, 0, ',', '.'),
                default => null,
            };
            $sudahAda[$kunci] ??= $b['baris'];

            $b = [
                'baris' => $b['baris'],
                'sku' => $b['sku'],
                'satuan' => $s?->nama ?? $b['satuan'],
                'nama' => $s ? $s->varian->nama_lengkap : trim($b['nama_produk'].' '.$b['ukuran']),
                'satuan_id' => $s?->id,
                'harga_lama' => $s?->harga,
                'harga_baru' => is_int($harga) ? $harga : null,
                'status' => $alasan !== null ? 'bermasalah' : ($s->harga === $harga ? 'tetap' : 'berubah'),
                'alasan' => $alasan,
                'peringatan' => $alasan === null && $s->harga !== $harga ? $this->peringatan($s, $harga) : null,
            ];
        }
        unset($b);

        $jumlah = array_count_values(array_column($baris, 'status'));

        return [
            'baris' => $baris,
            'ringkasan' => [
                'nama_file' => $namaFile,
                'total' => count($baris),
                'berubah' => $jumlah['berubah'] ?? 0,
                'tetap' => $jumlah['tetap'] ?? 0,
                'bermasalah' => $jumlah['bermasalah'] ?? 0,
                'peringatan' => count(array_filter(array_column($baris, 'peringatan'))),
            ],
        ];
    }

    /**
     * Simpan semua baris berstatus "berubah" dalam satu transaksi. Satuan yang harganya sudah diubah orang lain sejak
     * pratinjau (atau sudah dihapus) dilewati, supaya perubahan terbaru tidak tertimpa diam-diam.
     *
     * @return array{nama_file: string, diubah: int, bentrok: array<int, string>}
     */
    public function simpan(array $baris, string $namaFile): array
    {
        $ubah = collect($baris)->where('status', 'berubah')->keyBy('satuan_id');
        $hasil = ['nama_file' => $namaFile, 'diubah' => 0, 'bentrok' => []];

        DB::transaction(function () use ($ubah, &$hasil) {
            foreach ($ubah->chunk(500) as $potong) {
                $satuan = Satuan::whereIn('id', $potong->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($potong as $id => $b) {
                    $s = $satuan->get($id);
                    if (! $s || $s->harga !== $b['harga_lama']) {
                        $hasil['bentrok'][] = "{$b['nama']} ({$b['satuan']})";

                        continue;
                    }
                    $s->update(['harga' => $b['harga_baru']]);
                    $hasil['diubah']++;
                }
            }
        }, 3);

        return $hasil;
    }

    /** Daftar harga satuan yang masih dijual, siap diubah di Excel lalu diunggah lagi. */
    public function unduh(): string
    {
        $satuan = $this->kueri()->where('satuan.aktif', true)
            ->whereHas('varian', fn ($v) => $v->where('aktif', true)->whereHas('produk', fn ($p) => $p->where('aktif', true)))
            ->get()
            ->sortBy(fn (Satuan $s) => [mb_strtolower($s->varian->nama_lengkap), $s->varian->sku, $s->isi]);

        $baris = [self::KOLOM];
        foreach ($satuan as $s) {
            $baris[] = [$s->varian->sku, $s->varian->produk->nama, (string) $s->varian->ukuran, $s->nama, $s->isi, $s->harga];
        }

        return BacaCsv::tulis($baris);
    }

    private function peringatan(Satuan $s, int $harga): ?string
    {
        $modal = (int) $s->varian->harga_beli * $s->isi;

        return match (true) {
            abs($harga - $s->harga) * 100 >= $s->harga * self::PERSEN_JANGGAL => 'Berubah '.round(($harga - $s->harga) * 100 / max(1, $s->harga)).'%, cek lagi',
            $modal > 0 && $harga < $modal => 'Di bawah harga beli (Rp '.number_format($modal, 0, ',', '.').')',
            default => null,
        };
    }

    /** @return array<string, Satuan> */
    private function satuanMenurutKunci(array $sku): array
    {
        $hasil = [];
        foreach (array_chunk(array_values(array_unique($sku)), 1000) as $potong) {
            foreach ($this->kueri()->whereHas('varian', fn ($v) => $v->whereIn('sku', $potong))->get() as $s) {
                $hasil[$this->kunci($s->varian->sku, $s->nama)] = $s;
            }
        }

        return $hasil;
    }

    private function kueri()
    {
        return Satuan::query()->with(['varian:id,produk_id,sku,ukuran,harga_beli', 'varian.produk:id,nama']);
    }

    private function kunci(string $sku, string $satuan): string
    {
        return mb_strtolower(trim($sku)).'|'.mb_strtolower(trim($satuan));
    }
}
