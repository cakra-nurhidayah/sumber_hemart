<?php

namespace App\Services;

use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Penjualan;
use App\Models\RiwayatStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perubahan status penjualan yang menyentuh stok/poin/pembayaran.
 * Dipakai owner sekarang; alur kasir & online nanti memakai service yang sama.
 */
class PenjualanService
{
    public function __construct(private StokService $stok, private PoinService $poin) {}

    /**
     * Batalkan penjualan: stok dikembalikan (kartu_stok jenis "batal"), poin yang dipakai dikembalikan (mutasi "kembali").
     *
     * @param  array<int, string>  $statusBoleh  status asal yang boleh dibatalkan
     */
    public function batalkan(Penjualan $penjualan, int $olehId, string $alasan, array $statusBoleh, string $catatanRiwayat): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $olehId, $alasan, $statusBoleh, $catatanRiwayat) {
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, $statusBoleh, true)) {
                throw ValidationException::withMessages(['alasan_batal' => "Transaksi {$p->no_faktur} sudah berstatus ".str_replace('_', ' ', $p->status).', tidak bisa dibatalkan.']);
            }

            $statusLama = $p->status;
            $p->forceFill([
                'status' => 'dibatalkan',
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => $olehId,
                'alasan_batal' => $alasan,
            ])->save();

            RiwayatStatus::create([
                'penjualan_id' => $p->id,
                'dari_status' => $statusLama,
                'ke_status' => 'dibatalkan',
                'diubah_oleh' => $olehId,
                'catatan' => $catatanRiwayat,
            ]);

            // Stok kembali sesuai jumlah_stok (satuan terkecil) per varian
            $kembali = [];
            foreach ($p->detail()->get(['varian_id', 'jumlah_stok']) as $d) {
                $kembali[$d->varian_id] = ($kembali[$d->varian_id] ?? 0) + $d->jumlah_stok;
            }
            $this->stok->ubah($kembali, 'batal', $olehId, 'penjualan', $p->id, "Batal {$p->no_faktur}: {$alasan}");

            // Poin kembali = poin bersih yang terpakai di penjualan ini (pakai − kembali sebelumnya)
            $poinTerpakai = -(int) MutasiPoin::where('penjualan_id', $p->id)->sum('poin');
            if ($p->pelanggan_id && $poinTerpakai > 0) {
                $this->poin->mutasi($p->pelanggan_id, 'kembali', $poinTerpakai, ['penjualan_id' => $p->id], $olehId, "Batal {$p->no_faktur}");
            }

            return $p;
        });
    }

    /** Setujui bukti transfer/QRIS: pembayaran lunas, pesanan menunggu_pembayaran → baru. */
    public function setujuiPembayaran(Pembayaran $pembayaran, int $olehId): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $olehId) {
            $bayar = $this->kunciMenungguVerifikasi($pembayaran);
            $bayar->forceFill(['status' => 'lunas', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => null])->save();

            $p = Penjualan::whereKey($bayar->penjualan_id)->lockForUpdate()->firstOrFail();
            if ($p->status === 'menunggu_pembayaran') {
                $p->forceFill(['status' => 'baru'])->save();
                RiwayatStatus::create([
                    'penjualan_id' => $p->id, 'dari_status' => 'menunggu_pembayaran', 'ke_status' => 'baru',
                    'diubah_oleh' => $olehId, 'catatan' => 'Bukti '.($bayar->metode === 'qris' ? 'QRIS' : 'transfer').' disetujui',
                ]);
            }

            return $bayar;
        });
    }

    /**
     * Tolak bukti: pembayaran "ditolak" + alasan. Pesanan tetap menunggu_pembayaran supaya pelanggan bisa unggah ulang
     * [Asumsi, Hal terbuka: kebijakan setelah ditolak]; pembatalan otomatis setelah batas_bayar dikerjakan di modul online.
     */
    public function tolakPembayaran(Pembayaran $pembayaran, int $olehId, string $alasan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $olehId, $alasan) {
            $bayar = $this->kunciMenungguVerifikasi($pembayaran);
            $bayar->forceFill(['status' => 'ditolak', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => $alasan])->save();

            RiwayatStatus::create([
                'penjualan_id' => $bayar->penjualan_id, 'dari_status' => 'menunggu_pembayaran', 'ke_status' => 'menunggu_pembayaran',
                'diubah_oleh' => $olehId, 'catatan' => 'Bukti bayar ditolak: '.$alasan,
            ]);

            return $bayar;
        });
    }

    private function kunciMenungguVerifikasi(Pembayaran $pembayaran): Pembayaran
    {
        $bayar = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
        if ($bayar->status !== 'menunggu_verifikasi') {
            throw ValidationException::withMessages(['pembayaran' => 'Pembayaran ini sudah diproses ('.str_replace('_', ' ', $bayar->status).').']);
        }

        return $bayar;
    }
}
