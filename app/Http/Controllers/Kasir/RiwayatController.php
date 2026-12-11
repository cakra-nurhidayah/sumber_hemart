<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\Penjualan;
use Illuminate\View\View;

/**
 * Riwayat Hari Ini (E9 sisi kasir): hanya lihat + cetak ulang. Selalu hari ini (Asia/Jakarta), tanpa parameter tanggal.
 * Yang tampil: transaksi yang SELESAI hari ini (kasir & online), termasuk yang kemudian dibatalkan owner (dicoret, tidak dihitung).
 * Pesanan online yang dibatalkan sebelum selesai tidak tampil: uangnya tidak pernah masuk laci.
 * Semua kasir terlihat (nama kasir ditampilkan) [Asumsi].
 */
class RiwayatController extends Controller
{
    public function __invoke(): View
    {
        $awal = today();
        $akhir = today()->endOfDay();

        $transaksi = Penjualan::query()
            ->with([
                'detail:id,penjualan_id,nama_barang,nama_satuan,jumlah,subtotal',
                'pembayaran:id,penjualan_id,metode',
                'pelanggan:id,nama',
                'kasir:id,nama',
            ])
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->whereBetween('selesai_pada', [$awal, $akhir])
            ->orderByDesc('selesai_pada')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Penjualan $p) => [
                'id' => $p->id,
                'no_faktur' => $p->no_faktur,
                'created_at' => $p->selesai_pada->toDateTimeString(),
                'kanal' => $p->kanal,
                'status' => $p->status,
                'kasir_nama' => $p->kasir?->nama ?? '-',
                'pelanggan_nama' => $p->pelanggan?->nama,
                // Satu penjualan bisa punya beberapa baris pembayaran di skema; tampilan memakai yang pertama
                'metode' => $p->pembayaran->first()?->metode ?? 'tunai',
                'subtotal' => $p->subtotal,
                'ongkir' => $p->ongkir,
                'potongan_poin' => $p->potongan_poin,
                'total' => $p->total,
                'alasan_batal' => $p->alasan_batal,
                'detail' => $p->detail->map(fn ($d) => [
                    'nama_barang' => $d->nama_barang,
                    'nama_satuan' => $d->nama_satuan,
                    'jumlah' => $d->jumlah,
                    'subtotal' => $d->subtotal,
                ])->all(),
            ])
            ->all();

        return view('kasir.riwayat', [
            'hariIni' => $awal->toDateString(),
            'transaksi' => $transaksi,
            // Uang tunai keluar dari laci karena tukar poin (J2b)
            'tunaiTukarPoin' => (int) MutasiPoin::where('jenis', 'tarik')->whereBetween('created_at', [$awal, $akhir])->sum('nilai_rupiah'),
        ]);
    }
}
