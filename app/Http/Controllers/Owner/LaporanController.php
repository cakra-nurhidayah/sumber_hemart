<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\Pengaturan;
use App\Models\SetoranMinyak;
use App\Models\User;
use App\Models\Varian;
use App\Services\LaporanService;
use App\Support\BacaCsv;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Laporan owner: Penjualan (L2+L5), Produk Terlaris (L3), Stok (L4), Minyak Jelantah (K4). Semua filter lewat query string. */
class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $laporan): View
    {
        // ---------- Penjualan ----------
        [$periode, $kanal, $dari, $sampai] = $this->filterPenjualan($request);

        // ---------- Terlaris ----------
        $rentangTerlaris = in_array($request->query('rentang'), ['hari', 'minggu', 'bulan'], true) ? $request->query('rentang') : 'minggu';
        $dariTerlaris = match ($rentangTerlaris) {
            'hari' => today(),
            'bulan' => today()->subDays(29),
            default => today()->subDays(6),
        };

        // ---------- Stok ----------
        $stok = Varian::query()->where('aktif', true)->selectRaw('COUNT(*) as total,
            SUM(CASE WHEN stok <= 0 THEN 1 ELSE 0 END) as habis,
            SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END) as menipis,
            COALESCE(SUM(CASE WHEN harga_beli IS NOT NULL THEN stok * harga_beli END), 0) as nilai,
            SUM(CASE WHEN harga_beli IS NULL THEN 1 ELSE 0 END) as tanpa_harga')->first();

        // ---------- Minyak ----------
        $semuaWaktu = $request->query('rentang_minyak') === 'semua';
        $setoran = SetoranMinyak::query()->when(! $semuaWaktu, fn ($q) => $q->where('created_at', '>=', today()->startOfMonth()));
        $agregatMinyak = (clone $setoran)->selectRaw("
            COALESCE(SUM(CASE WHEN status = 'diterima' THEN berat_gram END), 0) as berat,
            SUM(CASE WHEN status = 'diterima' THEN 1 ELSE 0 END) as diterima,
            SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak")->first();

        return view('owner.laporan', [
            'dari' => $periode === 'harian' ? $dari->toDateString() : $dari->format('Y-m'),
            'sampai' => $periode === 'harian' ? $sampai->toDateString() : $sampai->format('Y-m'),
            'penjualanPerPeriode' => $laporan->perPeriode($dari, $sampai, $periode, $kanal),
            'ringkasanPenjualan' => $laporan->ringkasan($dari, $sampai, $kanal),
            'penjualanPerKanal' => [
                ['kanal' => 'kasir', 'label' => 'Kasir Toko', 'total' => $kanal === 'online' ? 0 : (int) $laporan->selesai($dari, $sampai, 'kasir')->sum('subtotal')],
                ['kanal' => 'online', 'label' => 'Pesanan Online', 'total' => $kanal === 'kasir' ? 0 : (int) $laporan->selesai($dari, $sampai, 'online')->sum('subtotal')],
            ],
            'penjualanPerMetode' => $laporan->perMetode($dari, $sampai, $kanal),
            'penjualanPerKasir' => $laporan->perKasir($dari, $sampai, $kanal),
            'produkTerlaris' => $laporan->terlaris($dariTerlaris, today(), $request->query('urut') === 'omzet' ? 'omzet' : 'jumlah'),
            'ringkasanStok' => [
                'total_varian' => (int) $stok->total,
                'stok_menipis' => (int) $stok->menipis,
                'stok_habis' => (int) $stok->habis,
                'nilai_stok' => (int) $stok->nilai,
                'varian_tanpa_harga_beli' => (int) $stok->tanpa_harga,
            ],
            'stokPerluRestock' => $laporan->perluRestock()
                ->with('produk:id,nama,kategori_id', 'produk.kategori:id,nama')
                ->orderBy('stok')->orderBy('id')->limit(100)->get()
                ->map(fn (Varian $v) => [
                    'varian_id' => $v->id, 'nama' => $v->produk->nama, 'ukuran' => $v->ukuran, 'sku' => $v->sku,
                    'kategori_nama' => $v->produk->kategori?->nama ?? '-', 'stok' => $v->stok, 'stok_minimum' => $v->stok_minimum,
                ])->all(),
            'pengaturan' => [
                'tarif_minyak_per_kg' => Pengaturan::angka('tarif_minyak_per_kg', 8000),
                'nilai_poin_rupiah' => Pengaturan::angka('nilai_poin_rupiah', 1000),
            ],
            'ringkasanMinyak' => [
                'berat_gram_diterima' => (int) $agregatMinyak->berat,
                'setoran_diterima' => (int) $agregatMinyak->diterima,
                'setoran_ditolak' => (int) $agregatMinyak->ditolak,
                'poin_beredar' => (int) User::where('peran', 'pelanggan')->sum('saldo_poin'),
                'poin_ditukar' => (int) -MutasiPoin::whereIn('jenis', ['pakai', 'tarik'])
                    ->when(! $semuaWaktu, fn ($q) => $q->where('created_at', '>=', today()->startOfMonth()))->sum('poin')
                    - (int) MutasiPoin::where('jenis', 'kembali')
                        ->when(! $semuaWaktu, fn ($q) => $q->where('created_at', '>=', today()->startOfMonth()))->sum('poin'),
            ],
            'setoranTerbaru' => SetoranMinyak::with('pengguna:id,nama')->latest('id')->limit(5)->get()
                ->map(fn ($s) => [
                    'id' => $s->id, 'created_at' => $s->created_at->toDateTimeString(), 'pelanggan_nama' => $s->pengguna?->nama ?? '-',
                    'berat_gram' => $s->berat_gram, 'status' => $s->status, 'poin' => $s->poin, 'alasan_tolak' => $s->alasan_tolak,
                ])->all(),
        ]);
    }

    /** Unduh penjualan (satu baris per transaksi) sesuai filter tanggal dan kanal. CSV, dibuka langsung di Excel. */
    public function ekspor(Request $request, LaporanService $laporan): Response
    {
        [, $kanal, $dari, $sampai] = $this->filterPenjualan($request);
        $nama = 'laporan-penjualan-'.$dari->toDateString().'-sd-'.$sampai->toDateString().($kanal ? "-{$kanal}" : '').'.csv';

        return response(BacaCsv::tulis($laporan->barisEkspor($dari, $sampai, $kanal)), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    /** @return array{0: string, 1: ?string, 2: Carbon, 3: Carbon} periode, kanal, dari, sampai */
    private function filterPenjualan(Request $request): array
    {
        $periode = $request->query('periode') === 'bulanan' ? 'bulanan' : 'harian';
        $kanal = in_array($request->query('kanal'), ['kasir', 'online'], true) ? $request->query('kanal') : null;

        return [$periode, $kanal, ...$this->rentang($request, $periode)];
    }

    /**
     * Rentang dari query; nilai rusak/masa depan → default, dibatasi 92 hari (harian) / 24 bulan (bulanan).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rentang(Request $request, string $periode): array
    {
        $harian = $periode === 'harian';
        $format = $harian ? 'Y-m-d' : 'Y-m';
        $baca = function ($v) use ($format) {
            if (! is_string($v) || ! preg_match($format === 'Y-m-d' ? '/^\d{4}-\d{2}-\d{2}$/' : '/^\d{4}-\d{2}$/', $v)) {
                return null;
            }
            try {
                $c = Carbon::createFromFormat($format === 'Y-m' ? 'Y-m-d' : $format, $format === 'Y-m' ? $v.'-01' : $v)->startOfDay();
            } catch (\Throwable) {
                return null;
            }

            return $c->format($format) === $v ? $c : null; // tolak 2026-02-31
        };

        $hariIni = today();
        $dari = $baca($request->query('dari')) ?? ($harian ? $hariIni->copy()->subDays(6) : $hariIni->copy()->subMonths(6)->startOfMonth());
        $sampai = $baca($request->query('sampai')) ?? $hariIni->copy();
        $sampai = $harian ? $sampai : $sampai->copy()->endOfMonth()->startOfDay();
        if ($sampai->gt($hariIni)) {
            $sampai = $hariIni->copy();
        }
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$harian ? $sampai->copy() : $sampai->copy()->startOfMonth(), $harian ? $dari->copy() : $dari->copy()->endOfMonth()->min($hariIni)];
        }
        if ($harian && $dari->diffInDays($sampai) > 92) {
            $dari = $sampai->copy()->subDays(92);
        }
        if (! $harian && $dari->diffInMonths($sampai) > 24) {
            $dari = $sampai->copy()->subMonths(24)->startOfMonth();
        }

        return [$dari, $sampai];
    }
}
