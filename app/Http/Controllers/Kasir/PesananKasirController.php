<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Penjualan;
use App\Models\User;
use App\Services\PenjualanService;
use App\Support\FormatPesanan;
use App\Support\StatusPesanan;
use App\Support\Toko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pesanan Online di sisi kasir (F7, G4, I1–I5). Hanya kanal online/manual; transaksi POS tidak diproses di sini.
 * Owner juga boleh membuka halaman ini dan membatalkan pesanan yang sudah dibayar (pengembalian uang di luar sistem).
 */
class PesananKasirController extends Controller
{
    public const TAB = [
        'baru' => ['baru'],
        'disiapkan' => ['disiapkan'],
        'jalan' => ['diantar', 'siap_diambil'],
        'menunggu' => ['menunggu_pembayaran'],
        'selesai' => ['selesai'],
    ];

    public function __construct(private PenjualanService $service) {}

    public function index(Request $request): View
    {
        $this->service->batalkanKedaluwarsa(); // tanpa cron pun pesanan lewat batas bayar tidak menggantung

        $tabAktif = array_key_exists((string) $request->query('tab'), self::TAB) ? $request->query('tab') : 'baru';
        $online = fn () => Penjualan::whereIn('kanal', ['online', 'manual']);
        $selesaiHariIni = fn ($q) => $q->where(fn ($w) => $w->where('status', '!=', 'selesai')->orWhere('selesai_pada', '>=', today()));

        $perStatus = $selesaiHariIni($online())->whereIn('status', array_merge(...array_values(self::TAB)))
            ->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $hitungTab = array_map(fn ($status) => (int) collect($status)->sum(fn ($s) => $perStatus[$s] ?? 0), self::TAB);

        $relasi = ['detail', 'pembayaran', 'riwayatStatus.pengubah:id,nama', 'pelanggan:id,nama'];
        $pesanan = $selesaiHariIni($online())->whereIn('status', self::TAB[$tabAktif])->with($relasi)
            // Antrean: terlama dulu (FIFO); tab selesai: terbaru dulu
            ->orderBy($tabAktif === 'selesai' ? 'selesai_pada' : 'created_at', $tabAktif === 'selesai' ? 'desc' : 'asc')
            ->limit(100)->get();

        $idDetail = (int) $request->query('detail');
        $dipilih = $idDetail ? $online()->with($relasi)->find($idDetail) : null;

        return view('kasir.pesanan', [
            'hariIni' => today()->toDateString(),
            'tarifPerKm' => Toko::pengaturan()['tarif_ongkir_per_km'],
            // Pengantar tidak punya akun [Asumsi]: isian bebas + saran dari nama yang pernah dipakai 60 hari terakhir
            'pengantar' => Penjualan::whereNotNull('nama_pengantar')->where('created_at', '>=', now()->subDays(60))
                ->distinct()->orderBy('nama_pengantar')->limit(15)->pluck('nama_pengantar')->all(),
            'tabAktif' => $tabAktif,
            'hitungTab' => $hitungTab,
            'pesanan' => $pesanan->map(fn ($p) => FormatPesanan::data($p))->all(),
            'dipilih' => $dipilih ? FormatPesanan::data($dipilih) : null,
            'bisaBatalLunas' => $request->user()->peran === User::PERAN_OWNER,
        ]);
    }

    /** F7: dipanggil layout kasir tiap 15 detik. */
    public function ringkas(): JsonResponse
    {
        return response()->json([
            'baru' => Penjualan::whereIn('kanal', ['online', 'manual'])->where('status', 'baru')->count(),
        ]);
    }

    public function status(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $data = $request->validate([
            'ke_status' => ['required', 'in:disiapkan,diantar,siap_diambil,selesai'],
            'nama_pengantar' => ['nullable', 'string', 'max:100'],
            'uang_diterima' => ['nullable', 'boolean'],
        ]);

        $p = $this->service->majukanStatus(
            $penjualan,
            $data['ke_status'],
            $request->user()->id,
            isset($data['nama_pengantar']) ? preg_replace('/\s+/', ' ', trim($data['nama_pengantar'])) : null,
            $request->boolean('uang_diterima'),
        );

        $tab = collect(self::TAB)->search(fn ($s) => in_array($p->status, $s, true)) ?: 'baru';

        return redirect()->route('kasir.pesanan', ['tab' => $tab, 'detail' => $p->id])
            ->with('status', "{$p->no_faktur}: ".str_replace('_', ' ', $p->status).'.');
    }

    public function ongkir(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $request->merge(['ongkir' => preg_replace('/\D/', '', (string) $request->input('ongkir'))]);
        $data = $request->validate([
            'ongkir' => ['required', 'integer', 'min:0', 'max:1000000'],
            'alasan_ongkir' => ['required', 'string', 'min:5', 'max:255'],
        ], ['alasan_ongkir.required' => 'Tulis alasan perubahan ongkir.', 'alasan_ongkir.min' => 'Alasan minimal 5 karakter.']);

        $this->service->ubahOngkir($penjualan, (int) $data['ongkir'], $data['alasan_ongkir'], $request->user()->id);

        return back()->with('status', 'Ongkir diperbarui.');
    }

    public function batal(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $alasan = $request->validate(
            ['alasan_batal' => ['required', 'string', 'min:10', 'max:255']],
            ['alasan_batal.required' => 'Tulis alasan pembatalan.', 'alasan_batal.min' => 'Alasan minimal 10 karakter.']
        )['alasan_batal'];

        // Kasir tidak membatalkan pesanan yang uang transfer/QRIS-nya sudah masuk atau sedang dicek; owner boleh.
        $owner = $request->user()->peran === User::PERAN_OWNER;
        $this->service->batalkan($penjualan, $request->user()->id, $alasan, StatusPesanan::BERJALAN,
            $owner ? 'Dibatalkan owner' : 'Dibatalkan kasir', $owner ? [] : ['lunas', 'menunggu_verifikasi']);

        return redirect()->route('kasir.pesanan', ['tab' => $request->query('tab')])->with('status', "Pesanan {$penjualan->no_faktur} dibatalkan.");
    }

    private function pastikanOnline(Penjualan $penjualan): void
    {
        abort_unless(in_array($penjualan->kanal, ['online', 'manual'], true), 404);
    }
}
