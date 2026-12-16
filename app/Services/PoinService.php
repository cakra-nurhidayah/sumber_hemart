<?php

namespace App\Services;

use App\Models\MutasiPoin;
use App\Models\SetoranMinyak;
use App\Models\User;
use App\Support\Toko;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

    /**
     * K2 + J1: setoran minyak jelantah. Tarif dan nilai poin dibaca dari pengaturan SAAT INI lalu di-snapshot,
     * sehingga perubahan pengaturan tidak mengubah riwayat. Ditolak → nilai 0, poin 0, tanpa mutasi.
     * poin = floor(nilai ÷ nilai_poin_rupiah) [Asumsi, Hal terbuka #12: pecahan dibulatkan ke bawah].
     */
    public function setor(int $pelangganId, int $beratGram, bool $diterima, ?string $alasanTolak, int $olehId): SetoranMinyak
    {
        $toko = Toko::pengaturan();
        $tarif = $toko['tarif_minyak_per_kg'];
        $nilaiPoin = $toko['nilai_poin_rupiah'];
        $nilai = $diterima ? (int) round($beratGram * $tarif / 1000) : 0;
        $poin = intdiv($nilai, $nilaiPoin);

        return DB::transaction(function () use ($pelangganId, $beratGram, $diterima, $alasanTolak, $olehId, $tarif, $nilaiPoin, $nilai, $poin) {
            $setoran = SetoranMinyak::create([
                'pengguna_id' => $pelangganId,
                'berat_gram' => $beratGram,
                'tarif_per_kg' => $tarif,
                'nilai' => $nilai,
                'nilai_poin_rupiah' => $nilaiPoin,
                'poin' => $poin,
                'status' => $diterima ? 'diterima' : 'ditolak',
                'alasan_tolak' => $diterima ? null : $alasanTolak,
                'diterima_oleh' => $olehId,
            ]);

            // Setoran sangat kecil bisa diterima dengan 0 poin (mis. 0,1 kg = Rp800 < 1 poin): tercatat, tanpa mutasi
            if ($poin > 0) {
                $kg = rtrim(rtrim(number_format($beratGram / 1000, 2, ',', '.'), '0'), ',');
                $this->mutasi($pelangganId, 'dapat', $poin, ['setoran_minyak_id' => $setoran->id], $olehId, "Setoran minyak {$kg} kg");
            }

            return $setoran;
        });
    }

    /** Koreksi owner (salah timbang/ketik). Riwayat lama tetap, koreksi jadi mutasi baru beserta alasannya. */
    public function koreksi(int $pelangganId, int $poin, string $alasan, int $olehId): MutasiPoin
    {
        try {
            return $this->mutasi($pelangganId, 'penyesuaian', $poin, [], $olehId, $alasan);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['poin' => $e->getMessage()])->errorBag('koreksiPoin');
        }
    }

    /** J2b: tukar poin jadi uang tunai di kasir. Minimal tukar dan saldo dicek di sini (saldo setelah dikunci). */
    public function tarik(int $pelangganId, int $poin, int $olehId): MutasiPoin
    {
        $toko = Toko::pengaturan();
        if ($poin < $toko['minimal_tukar_poin']) {
            throw ValidationException::withMessages(['poin' => "Minimal tukar {$toko['minimal_tukar_poin']} poin."]);
        }
        $rupiah = $poin * $toko['nilai_poin_rupiah'];

        try {
            return $this->mutasi($pelangganId, 'tarik', -$poin, [], $olehId,
                'Tukar tunai Rp '.number_format($rupiah, 0, ',', '.').' di kasir', $rupiah);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['poin' => $e->getMessage()]);
        }
    }
}
