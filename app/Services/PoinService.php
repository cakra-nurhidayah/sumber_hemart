<?php

namespace App\Services;

use App\Models\MutasiPoin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * SATU-SATUNYA pintu perubahan saldo poin (setoran minyak, tukar di kasir/online, tarik tunai, pembatalan).
 * Saldo dikunci (lockForUpdate) seperti stok; saldo tidak boleh minus; setiap perubahan ditulis ke mutasi_poin.
 */
class PoinService
{
    public const JENIS = ['dapat', 'pakai', 'kembali', 'tarik', 'penyesuaian'];

    /**
     * @param  int  $poin  bertanda: + menambah saldo (dapat/kembali), - mengurangi (pakai/tarik)
     */
    public function mutasi(int $penggunaId, string $jenis, int $poin, array $ref = [], ?int $olehId = null, ?string $catatan = null, ?int $nilaiRupiah = null): MutasiPoin
    {
        if (! in_array($jenis, self::JENIS, true) || $poin === 0) {
            throw new InvalidArgumentException('Mutasi poin tidak valid.');
        }

        return DB::transaction(function () use ($penggunaId, $jenis, $poin, $ref, $olehId, $catatan, $nilaiRupiah) {
            $pengguna = User::whereKey($penggunaId)->lockForUpdate()->firstOrFail();
            $saldoBaru = $pengguna->saldo_poin + $poin;
            if ($saldoBaru < 0) {
                throw new RuntimeException("Saldo poin tidak cukup (saldo {$pengguna->saldo_poin}, butuh ".abs($poin).').');
            }

            $pengguna->forceFill(['saldo_poin' => $saldoBaru])->save();

            return MutasiPoin::create([
                'pengguna_id' => $penggunaId,
                'penjualan_id' => $ref['penjualan_id'] ?? null,
                'setoran_minyak_id' => $ref['setoran_minyak_id'] ?? null,
                'jenis' => $jenis,
                'poin' => $poin,
                'saldo_akhir' => $saldoBaru,
                'nilai_rupiah' => $nilaiRupiah,
                'catatan' => $catatan,
                'dibuat_oleh' => $olehId,
            ]);
        });
    }
}
