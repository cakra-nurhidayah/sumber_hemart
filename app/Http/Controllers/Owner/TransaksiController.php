<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\BatalkanTransaksiRequest;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\User;
use App\Services\PenjualanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Transaksi (E9): riwayat semua kanal + pembatalan transaksi selesai oleh owner. */
class TransaksiController extends Controller
{
    private const GRUP_STATUS = [
        'selesai' => ['selesai'],
        'berjalan' => ['menunggu_pembayaran', 'baru', 'disiapkan', 'diantar', 'siap_diambil'],
        'dibatalkan' => ['dibatalkan'],
    ];

    private const RELASI = ['pelanggan:id,nama,no_hp', 'kasir:id,nama', 'pembayaran.verifikator:id,nama', 'pembayaran.bukti', 'detail', 'riwayatStatus.pengubah:id,nama', 'pembatal:id,nama'];

    public function index(Request $request): View
    {
        [$dari, $sampai] = $this->rentang($request);
        $kanal = in_array($request->query('kanal'), ['kasir', 'online', 'manual'], true) ? $request->query('kanal') : null;
        $status = array_key_exists((string) $request->query('status'), self::GRUP_STATUS) ? $request->query('status') : null;
        $kasirId = $request->integer('kasir') ?: null;
        $q = trim((string) $request->query('q', ''));

        $filter = function (Builder $query) use ($dari, $sampai, $kanal, $kasirId, $q) {
            $query->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
                ->when($kanal, fn ($w) => $w->where('kanal', $kanal))
                ->when($kasirId, fn ($w) => $w->where('kasir_id', $kasirId))
                ->when($q !== '', fn ($w) => $w->where(fn ($c) => $c
                    ->where('no_faktur', 'like', addcslashes($q, '%_\\').'%')
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', '%'.addcslashes($q, '%_\\').'%'))));
        };

        $ringkasanStatus = Penjualan::query()->tap($filter)
            ->selectRaw('status, COUNT(*) as jumlah, SUM(subtotal) as nilai, SUM(ongkir) as ongkir, SUM(potongan_poin) as potongan')->groupBy('status')->get()->keyBy('status');

        $paginasi = Penjualan::query()->tap($filter)
            ->when($status, fn ($w) => $w->whereIn('status', self::GRUP_STATUS[$status]))
            ->with(self::RELASI)
            ->latest('id')
            ->paginate(20)->withQueryString();

        $dipilih = null;
        if ($idDetail = $request->integer('detail')) {
            $model = $paginasi->getCollection()->firstWhere('id', $idDetail)
                ?? Penjualan::with(self::RELASI)->find($idDetail);
            $dipilih = $model ? $this->keArray($model) : null;
        }

        return view('owner.transaksi', [
            'hariIni' => today()->toDateString(),
            'nilaiPoinRupiah' => Pengaturan::angka('nilai_poin_rupiah', 1000),
            'daftarKasir' => User::whereIn('peran', [User::PERAN_KASIR, User::PERAN_OWNER])->orderBy('nama')->get(['id', 'nama']),
            'transaksi' => $paginasi->getCollection()->map(fn ($p) => $this->keArray($p))->all(),
            'paginasi' => $paginasi,
            'ringkasan' => [
                // Sama dengan Beranda & Laporan: harga barang saja, ongkir & potongan poin disebut terpisah
                'total_selesai' => (int) ($ringkasanStatus['selesai']->nilai ?? 0),
                'ongkir_selesai' => (int) ($ringkasanStatus['selesai']->ongkir ?? 0),
                'potongan_selesai' => (int) ($ringkasanStatus['selesai']->potongan ?? 0),
                'jumlah_selesai' => (int) ($ringkasanStatus['selesai']->jumlah ?? 0),
                'jumlah_batal' => (int) ($ringkasanStatus['dibatalkan']->jumlah ?? 0),
                'jumlah_berjalan' => (int) $ringkasanStatus->whereIn('status', self::GRUP_STATUS['berjalan'])->sum('jumlah'),
            ],
            'dipilih' => $dipilih,
        ]);
    }

    public function batalkan(BatalkanTransaksiRequest $request, Penjualan $penjualan, PenjualanService $service): RedirectResponse
    {
        // Hanya transaksi selesai; pesanan yang masih berjalan dibatalkan lewat alur status pesanan.
        $service->batalkan($penjualan, $request->user()->id, $request->validated('alasan_batal'), ['selesai'], 'Dibatalkan owner');

        return redirect()->to(url()->previous() ?: route('owner.transaksi'))
            ->with('sukses', "Transaksi {$penjualan->no_faktur} dibatalkan. Stok dan poin sudah dikembalikan; kembalikan uang pelanggan secara langsung.");
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function rentang(Request $request): array
    {
        $hariIni = today();
        $tanggal = function ($v) use ($hariIni) {
            if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return null;
            }
            try {
                $c = Carbon::createFromFormat('Y-m-d', $v)->startOfDay();
            } catch (\Throwable) {
                return null;
            }

            return $c->gt($hariIni) ? $hariIni->copy() : $c;
        };

        [$dari, $sampai] = match ($request->query('rentang')) {
            'kemarin' => [$hariIni->copy()->subDay(), $hariIni->copy()->subDay()],
            '7_hari' => [$hariIni->copy()->subDays(6), $hariIni->copy()],
            'kustom' => [$tanggal($request->query('dari')) ?? $hariIni->copy(), $tanggal($request->query('sampai')) ?? ($tanggal($request->query('dari')) ?? $hariIni->copy())],
            default => [$hariIni->copy(), $hariIni->copy()],
        };
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > 92) {
            $dari = $sampai->copy()->subDays(92); // batasi rentang supaya query tetap ringan
        }

        return [$dari, $sampai];
    }

    private function keArray(Penjualan $p): array
    {
        return [
            'id' => $p->id,
            'no_faktur' => $p->no_faktur,
            'kanal' => $p->kanal,
            'pengambilan' => $p->pengambilan,
            'status' => $p->status,
            'created_at' => $p->created_at->toDateTimeString(),
            'selesai_pada' => $p->selesai_pada?->toDateTimeString(),
            'dibatalkan_pada' => $p->dibatalkan_pada?->toDateTimeString(),
            'dibatalkan_oleh_nama' => $p->pembatal?->nama,
            'alasan_batal' => $p->alasan_batal,
            'pelanggan_nama' => $p->pelanggan?->nama ?? $p->nama_penerima,
            'pelanggan_no_hp' => $p->pelanggan?->no_hp ?? $p->no_hp_penerima,
            'kasir_nama' => $p->kasir?->nama,
            'alamat_antar' => $p->alamat_antar,
            'jarak_km' => $p->jarak_km !== null ? (float) $p->jarak_km : 0.0,
            'nama_pengantar' => $p->nama_pengantar,
            'subtotal' => $p->subtotal,
            'ongkir' => $p->ongkir,
            'potongan_poin' => $p->potongan_poin,
            'total' => $p->total,
            'detail' => $p->detail->map(fn ($d) => [
                'nama_barang' => $d->nama_barang, 'nama_satuan' => $d->nama_satuan, 'jumlah' => $d->jumlah,
                'isi' => $d->isi, 'jumlah_stok' => $d->jumlah_stok, 'harga' => $d->harga, 'subtotal' => $d->subtotal,
            ])->all(),
            'pembayaran' => $p->pembayaran->map(fn ($b) => [
                'metode' => $b->metode, 'jumlah' => $b->jumlah, 'uang_diterima' => $b->uang_diterima, 'status' => $b->status,
                'diterima_oleh' => $b->status === 'lunas' ? $b->verifikator?->nama : null,
                'diterima_pada' => $b->status === 'lunas' ? $b->diverifikasi_pada?->toDateTimeString() : null,
                'url_bukti' => ($bukti = $b->bukti->sortByDesc('id')->first()) ? route('kasir.bukti-bayar', $bukti) : null,
            ])->all(),
            'riwayat_status' => $p->riwayatStatus->map(fn ($r) => [
                'ke_status' => $r->ke_status, 'created_at' => $r->created_at->toDateTimeString(),
                'oleh' => $r->pengubah?->nama ?? 'Sistem', 'catatan' => $r->catatan,
            ])->all(),
        ];
    }
}
