<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Beranda owner. Angka memakai LaporanService yang sama dengan halaman Laporan. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, LaporanService $laporan): View
    {
        $hariIni = today();
        $ringkasanHariIni = $laporan->ringkasan($hariIni, $hariIni);
        $pesananBerjalan = Penjualan::whereIn('kanal', ['online', 'manual'])->whereIn('status', LaporanService::BERJALAN)->count();
        $stokMenipis = $laporan->perluRestock()->count();
        $menungguVerifikasi = Pembayaran::where('status', 'menunggu_verifikasi')->count();

        // Grafik 7 hari: tinggi batang relatif ke hari tertinggi
        $harian = $laporan->perPeriode($hariIni->copy()->subDays(6), $hariIni, 'harian');
        $totalHarian = array_map(fn ($r) => $r['total_kasir'] + $r['total_online'], $harian);
        $puncak = max($totalHarian) ?: 0;
        $weeklySales = array_map(fn ($r, $total) => [
            'hari' => $hariIni->copy()->setDateFrom($r['tanggal'])->locale('id')->translatedFormat('D'),
            'total_juta' => rtrim(rtrim(number_format($total / 1_000_000, 2, ',', '.'), '0'), ','),
            'persentase_tinggi' => $puncak ? max(4, (int) round($total / $puncak * 100)) : 4,
            'is_puncak' => $puncak > 0 && $total === $puncak,
            'is_hari_ini' => $r['tanggal'] === $hariIni->toDateString(),
        ], $harian, $totalHarian);

        $pesananOnline = Penjualan::whereIn('kanal', ['online', 'manual'])
            ->with('pelanggan:id,nama')->latest('id')->limit(5)->get();

        $notifikasi = [];
        if ($menungguVerifikasi) {
            $notifikasi[] = ['judul' => "{$menungguVerifikasi} bukti pembayaran menunggu verifikasi", 'created_at' => 'Sekarang'];
        }
        if ($stokMenipis) {
            $notifikasi[] = ['judul' => "{$stokMenipis} varian stoknya menipis atau habis", 'created_at' => 'Sekarang'];
        }
        if ($baru = $pesananOnline->firstWhere('status', 'baru')) {
            $notifikasi[] = ['judul' => 'Pesanan online baru dari '.($baru->pelanggan?->nama ?? $baru->nama_penerima ?? 'pelanggan'), 'created_at' => $baru->created_at->locale('id')->diffForHumans()];
        }

        return view('owner.dashboard', [
            'storeLocation' => Pengaturan::nilai('nama_toko', 'Sumber Hemart'),
            'ownerName' => $request->user()->nama,
            'tanggalHariIni' => $hariIni->locale('id')->translatedFormat('l, j F Y'),
            'hasUnreadNotifications' => count($notifikasi) > 0,
            'notifications' => $notifikasi,
            'summaryCards' => [
                ['judul' => 'Penjualan Hari Ini', 'nilai' => 'Rp '.number_format($ringkasanHariIni['total'], 0, ',', '.'), 'ikon' => 'payments', 'is_peringatan' => false, 'badge_label' => null, 'badge_variant' => null],
                ['judul' => 'Transaksi', 'nilai' => (string) $ringkasanHariIni['jumlah_transaksi'], 'ikon' => 'receipt_long', 'is_peringatan' => false, 'badge_label' => null, 'badge_variant' => null],
                ['judul' => 'Pesanan Online Berjalan', 'nilai' => (string) $pesananBerjalan, 'ikon' => 'local_shipping', 'is_peringatan' => false, 'badge_label' => null, 'badge_variant' => null],
                ['judul' => 'Stok Menipis', 'nilai' => (string) $stokMenipis, 'ikon' => 'inventory_2', 'is_peringatan' => $stokMenipis > 0,
                    'badge_label' => $stokMenipis > 0 ? 'Perlu Cek' : null, 'badge_variant' => $stokMenipis > 0 ? 'accent' : null],
            ],
            'totalPenjualan7Hari' => array_sum($totalHarian),
            'weeklySales' => $weeklySales,
            'topProducts' => array_map(fn ($p) => ['nama_barang' => $p['nama_barang'], 'total_terjual' => $p['jumlah_terjual']],
                $laporan->terlaris($hariIni, $hariIni, 'jumlah', 5)),
            'recentOnlineOrders' => $pesananOnline->map(fn (Penjualan $p) => [
                'no_faktur' => $p->no_faktur,
                'pelanggan_nama' => $p->pelanggan?->nama ?? $p->nama_penerima ?? '-',
                'total' => $p->total,
                'status' => $p->status,
                'created_at' => $p->created_at->locale('id')->diffForHumans(),
            ])->all(),
        ]);
    }
}
