<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\KartuStok;
use App\Models\Varian;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * SATU-SATUNYA pintu perubahan stok (kasir, online, barang masuk, opname, stok keluar, pembatalan).
 * - Baris varian dikunci (lockForUpdate) urut id supaya dua transaksi bersamaan tidak saling menimpa / deadlock.
 * - Kalau satu varian saja akan minus, SELURUH perubahan ditolak (tidak sebagian).
 * - Setiap perubahan ditulis ke kartu_stok (stok_sebelum, stok_sesudah, referensi, pengguna).
 */
class StokService
{
    public const JENIS = ['masuk', 'jual', 'batal', 'opname', 'retur', 'rusak', 'hilang'];

    /**
     * @param  array<int, int>  $perubahan  varian_id => perubahan bertanda (+ masuk, - keluar); 0 dilewati
     * @param  array<int, int>  $hargaBeli  varian_id => harga beli baru per satuan terkecil (khusus barang masuk)
     * @return array<int, Varian> varian setelah diubah, dikunci sampai transaksi pemanggil selesai
     *
     * @throws StokTidakCukupException
     */
    public function ubah(array $perubahan, string $jenis, ?int $penggunaId, ?string $refTipe = null, ?int $refId = null, ?string $catatan = null, array $hargaBeli = []): array
    {
        if (! in_array($jenis, self::JENIS, true)) {
            throw new InvalidArgumentException("Jenis kartu stok tidak dikenal: {$jenis}");
        }
        $perubahan = array_filter($perubahan, fn ($n) => (int) $n !== 0);
        if ($perubahan === []) {
            return [];
        }

        return DB::transaction(function () use ($perubahan, $jenis, $penggunaId, $refTipe, $refId, $catatan, $hargaBeli) {
            $varian = Varian::with('produk:id,nama')
                ->whereIn('id', array_keys($perubahan))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($varian->count() !== count($perubahan)) {
                throw new InvalidArgumentException('Ada varian yang tidak ditemukan.');
            }

            $kekurangan = [];
            foreach ($perubahan as $id => $n) {
                $v = $varian[$id];
                if ($v->stok + $n < 0) {
                    $kekurangan[] = "{$v->nama_lengkap} (stok {$v->stok}, butuh ".abs($n).')';
                }
            }
            if ($kekurangan) {
                throw new StokTidakCukupException($kekurangan);
            }

            $kartu = [];
            $sekarang = now();
            foreach ($perubahan as $id => $n) {
                $v = $varian[$id];
                $sebelum = $v->stok;
                $v->stok = $sebelum + $n;
                if (isset($hargaBeli[$id])) {
                    $v->harga_beli = (int) $hargaBeli[$id];
                }
                $v->save();

                $kartu[] = [
                    'varian_id' => $id,
                    'jenis' => $jenis,
                    'perubahan' => $n,
                    'stok_sebelum' => $sebelum,
                    'stok_sesudah' => $v->stok,
                    'pengguna_id' => $penggunaId,
                    'ref_tipe' => $refTipe,
                    'ref_id' => $refId,
                    'catatan' => $catatan !== null ? mb_substr($catatan, 0, 255) : null,
                    'created_at' => $sekarang,
                ];
            }
            KartuStok::insert($kartu);

            return $varian->all();
        });
    }
}
