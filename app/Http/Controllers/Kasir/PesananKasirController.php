<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\TolakPembayaranRequest;
use App\Models\BuktiBayar;
use App\Models\Penjualan;
use App\Models\User;
use App\Services\PenjualanService;
use App\Support\FormatPesanan;
use App\Support\StatusPesanan;
use App\Support\Toko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pesanan Online di sisi kasir (F7, G4, I1–I5) + cek pembayaran QRIS (H4, dari owner ke kasir 17 Des). Hanya kanal online/manual; transaksi POS tidak diproses di sini.
 * Owner juga boleh membuka halaman ini dan membatalkan pesanan yang sudah dibayar (pengembalian uang di luar sistem).
 */
class PesananKasirController extends Controller
{
    public const TAB = [
        'cek' => ['menunggu_pembayaran'], // bukti QRIS sudah dikirim, lihat Penjualan::scopePerluCekBayar()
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

        $online = fn () => Penjualan::pesanan();
        $selesaiHariIni = fn ($q) => $q->where(fn ($w) => $w->where('status', '!=', 'selesai')->orWhere('selesai_pada', '>=', today()));

        $perStatus = $selesaiHariIni($online())->whereIn('status', array_merge(...array_values(self::TAB)))
            ->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $hitungTab = array_map(fn ($status) => (int) collect($status)->sum(fn ($s) => $perStatus[$s] ?? 0), self::TAB);
        $hitungTab['cek'] = $online()->perluCekBayar()->count();
        $hitungTab['menunggu'] -= $hitungTab['cek'];

        // Tanpa ?tab=: buka Baru, kecuali yang ada hanya pembayaran yang perlu dicek
        $tabAktif = array_key_exists((string) $request->query('tab'), self::TAB) ? $request->query('tab')
            : ($hitungTab['baru'] === 0 && $hitungTab['cek'] > 0 ? 'cek' : 'baru');

        $relasi = ['detail', 'pembayaran', 'riwayatStatus.pengubah:id,nama', 'pelanggan:id,nama'];
        $pesanan = $selesaiHariIni($online())->whereIn('status', self::TAB[$tabAktif])->with($relasi)
            ->when($tabAktif === 'cek', fn ($q) => $q->perluCekBayar())
            ->when($tabAktif === 'menunggu', fn ($q) => $q->whereDoesntHave('pembayaran', fn ($b) => $b->where('status', 'menunggu_verifikasi')))
            // Antrean: terlama dulu (FIFO); tab selesai: terbaru dulu
            ->orderBy($tabAktif === 'selesai' ? 'selesai_pada' : 'created_at', $tabAktif === 'selesai' ? 'desc' : 'asc')
            ->limit(100)->get();

        $idDetail = (int) $request->query('detail');
        $dipilih = $idDetail ? $online()->with([...$relasi, 'pembayaran.bukti', 'pembayaran.verifikator:id,nama'])->find($idDetail) : null;

        return view('kasir.pesanan', [
            'hariIni' => today()->toDateString(),
            'tarifPerKm' => Toko::pengaturan()['tarif_ongkir_per_km'],
            'pengantar' => Toko::pengantar(), // diisi owner di Pengaturan
            'tabAktif' => $tabAktif,
            'hitungTab' => $hitungTab,
            'pesanan' => $pesanan->map(fn ($p) => FormatPesanan::data($p))->all(),
            'dipilih' => $dipilih ? FormatPesanan::data($dipilih) : null,
            'cekBayar' => $dipilih ? $this->cekBayar($dipilih) : null,
            'waTagihan' => $dipilih ? $this->waTagihan($dipilih) : null,
            'bisaBatalLunas' => $request->user()->peran === User::PERAN_OWNER,
        ]);
    }

    /** F7: dipanggil layout kasir tiap 15 detik. */
    public function ringkas(): JsonResponse
    {
        return response()->json(Penjualan::antreanKasir());
    }

    /** Kasir sudah melihat uangnya masuk di aplikasi QRIS toko. */
    public function setujuiBayar(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $data = $request->validate(['bukti_id' => ['nullable', 'integer']]);
        $p = $this->service->setujuiPembayaran($penjualan, $request->user()->id, isset($data['bukti_id']) ? (int) $data['bukti_id'] : null);

        return redirect()->route('kasir.pesanan', ['tab' => 'baru', 'detail' => $p->id])
            ->with('status', "Pembayaran {$p->no_faktur} diterima. Pesanan siap disiapkan.");
    }

    public function tolakBayar(TolakPembayaranRequest $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $buktiId = $request->validated('bukti_id');
        $p = $this->service->tolakPembayaran($penjualan, $request->user()->id, $request->validated('alasan_tolak'), $buktiId !== null ? (int) $buktiId : null);

        return redirect()->route('kasir.pesanan', ['tab' => 'menunggu', 'detail' => $p->id])
            ->with('status', "Bukti bayar {$p->no_faktur} ditolak. ".($p->kanal === 'manual' ? 'Minta bukti baru ke pelanggan lewat WA.' : 'Pelanggan bisa mengunggah ulang.'));
    }

    /** File bukti ada di disk privat; hanya kasir dan owner (middleware grup) yang bisa membukanya. */
    public function bukti(BuktiBayar $bukti): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($bukti->file), 404);

        return Storage::disk('local')->response($bukti->file, null, ['Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function status(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $data = $request->validate([
            'ke_status' => ['required', 'in:disiapkan,diantar,siap_diambil,selesai'],
            'nama_pengantar' => ['nullable', 'string', 'max:100'],
        ]);

        $p = $this->service->majukanStatus(
            $penjualan,
            $data['ke_status'],
            $request->user()->id,
            isset($data['nama_pengantar']) ? preg_replace('/\s+/', ' ', trim($data['nama_pengantar'])) : null,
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
            'alasan_ongkir' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->ubahOngkir($penjualan, (int) $data['ongkir'], $data['alasan_ongkir'] ?? null, $request->user()->id);

        return back()->with('status', 'Ongkir diperbarui.');
    }

    public function batal(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $this->pastikanOnline($penjualan);
        $alasan = $request->validate(
            ['alasan_batal' => ['required', 'string', 'min:10', 'max:255']],
            ['alasan_batal.required' => 'Tulis alasan pembatalan.', 'alasan_batal.min' => 'Alasan minimal 10 karakter.']
        )['alasan_batal'];

        // Bukti yang belum dicek: cek dulu (siapa pun). Uang QRIS sudah masuk: hanya owner, karena uangnya harus dikembalikan.
        $owner = $request->user()->peran === User::PERAN_OWNER;
        $this->service->batalkan($penjualan, $request->user()->id, $alasan, StatusPesanan::BERJALAN,
            $owner ? 'Dibatalkan owner' : 'Dibatalkan kasir', $owner ? ['menunggu_verifikasi'] : ['lunas', 'menunggu_verifikasi']);

        return redirect()->route('kasir.pesanan', ['tab' => $request->query('tab')])->with('status', "Pesanan {$penjualan->no_faktur} dibatalkan.");
    }

    /**
     * Bukti dan pemeriksa pembayaran terakhir. url null = belum ada bukti.
     *
     * @return array{bukti_id: ?int, url: ?string, dikirim_pada: ?string, diterima_oleh: ?string, diterima_pada: ?string}
     */
    private function cekBayar(Penjualan $p): array
    {
        $bayar = $p->pembayaran->sortByDesc('id')->first();
        $bukti = $bayar?->bukti->sortByDesc('id')->first();
        $lunas = $bayar?->status === 'lunas';

        return [
            'bukti_id' => $bukti?->id,
            'url' => $bukti ? route('kasir.bukti-bayar', $bukti) : null,
            'dikirim_pada' => $bukti?->created_at->toDateTimeString(),
            'diterima_oleh' => $lunas ? $bayar->verifikator?->nama : null,
            'diterima_pada' => $lunas ? $bayar->diverifikasi_pada?->toDateTimeString() : null,
        ];
    }

    /** Pesanan manual belum dibayar: tautan WA ke pelanggan berisi total dan batas waktu. */
    private function waTagihan(Penjualan $p): ?string
    {
        if ($p->kanal !== 'manual' || $p->status !== 'menunggu_pembayaran' || ! str_starts_with((string) $p->no_hp_penerima, '08')) {
            return null;
        }
        $toko = Toko::pengaturan();

        return 'https://wa.me/62'.substr($p->no_hp_penerima, 1).'?text='.rawurlencode(
            "Halo {$p->nama_penerima}, pesanan {$p->no_faktur} di {$toko['nama_toko']} total Rp ".number_format($p->total, 0, ',', '.').'. '
            .'Bayar lewat QRIS toko (gambar QRIS menyusul), lalu kirim bukti bayarnya ke sini sebelum pukul '.$p->batas_bayar?->format('H.i').'.');
    }

    private function pastikanOnline(Penjualan $penjualan): void
    {
        abort_unless(in_array($penjualan->kanal, ['online', 'manual'], true), 404);
    }
}
