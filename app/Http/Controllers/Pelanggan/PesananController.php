<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\BuktiBayar;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use App\Support\FormatPesanan;
use App\Support\Keranjang;
use App\Support\StatusPesanan;
use App\Support\Toko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Pesanan Saya, detail, batal, pesan lagi, bayar/unggah bukti (F6, F9, I3, H2, H3, H5).
 * Semua pencarian lewat pesananMilik(): pesanan orang lain → 404 (bukan 403), supaya keberadaan ID tidak bocor.
 */
class PesananController extends Controller
{
    public function __construct(private PenjualanService $service) {}

    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $this->service->batalkanKedaluwarsaMilik($userId);

        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'berjalan';
        $dasar = Penjualan::where('pelanggan_id', $userId)->whereIn('kanal', ['online', 'manual']);
        $hitung = [
            'berjalan' => (clone $dasar)->whereIn('status', StatusPesanan::BERJALAN)->count(),
            'riwayat' => (clone $dasar)->whereIn('status', ['selesai', 'dibatalkan'])->count(),
        ];
        $halaman = $dasar->whereIn('status', $tab === 'riwayat' ? ['selesai', 'dibatalkan'] : StatusPesanan::BERJALAN)
            ->with(['detail', 'pembayaran', 'riwayatStatus'])
            ->latest('id')->paginate(10)->withQueryString();

        return view('pelanggan.pesanan', [
            'pesanan' => $halaman->getCollection()->map(fn ($p) => FormatPesanan::data($p))->all(),
            'hitung' => $hitung,
            'paginator' => $halaman,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $p = $this->pesananMilik($request, $id);
        $data = FormatPesanan::data($p);

        return view('pelanggan.pesanan-detail', [
            'pesanan' => $data,
            'pengaturan' => Toko::pengaturan(),
            'urlStruk' => $p->status === 'selesai' ? URL::temporarySignedRoute('struk.digital', now()->addDays(30), $p) : null,
        ]);
    }

    /** Polling detail (±30 detik): hanya status, untuk memutuskan perlu muat ulang atau tidak. */
    public function status(Request $request, int $id): JsonResponse
    {
        $p = $this->pesananMilik($request, $id, muatRelasi: false);
        $bayar = $p->pembayaran()->latest('id')->value('status');

        return response()->json(['status' => $p->status, 'status_bayar' => $bayar]);
    }

    public function batal(Request $request, int $id): RedirectResponse
    {
        $p = $this->pesananMilik($request, $id, muatRelasi: false);
        $alasan = $request->validate(['alasan_batal' => ['required', 'string', 'max:255']], ['alasan_batal.required' => 'Pilih alasan pembatalan.'])['alasan_batal'];

        // Status dicek ulang setelah baris dikunci (kasir mungkin baru saja memproses). Transfer/QRIS yang sudah lunas
        // atau buktinya sedang dicek → uangnya mungkin sudah masuk, jadi urusan owner (sama dengan aturan kasir).
        $this->service->batalkan($p, $request->user()->id, $alasan, StatusPesanan::BOLEH_BATAL_PELANGGAN, 'Dibatalkan pelanggan', ['lunas', 'menunggu_verifikasi']);

        return redirect()->route('pelanggan.pesanan.detail', $p->id)->with('status', 'Pesanan dibatalkan.');
    }

    /** Pesan lagi: barang yang sama masuk keranjang dengan harga terbaru; yang tidak dijual lagi dilewati. */
    public function ulang(Request $request, int $id): RedirectResponse
    {
        $p = $this->pesananMilik($request, $id);
        $bisa = Keranjang::querySatuan()->whereIn('id', $p->detail->pluck('satuan_id'))->pluck('id')->all();
        $isi = Keranjang::isi();
        $masuk = 0;
        foreach ($p->detail as $d) {
            if (in_array($d->satuan_id, $bisa, true) && (isset($isi[$d->satuan_id]) || count($isi) < Keranjang::MAKS_BARIS)) {
                $isi[$d->satuan_id] = ($isi[$d->satuan_id] ?? 0) + $d->jumlah;
                Keranjang::simpan($d->satuan_id, $isi[$d->satuan_id]);
                $masuk++;
            }
        }
        $lewat = $p->detail->count() - $masuk;

        return redirect()->route('pelanggan.keranjang')->with('status', $masuk === 0
            ? 'Barang di pesanan ini sudah tidak dijual.'
            : "{$masuk} barang masuk keranjang".($lewat > 0 ? ", {$lewat} sudah tidak dijual" : '').'. Cek stok sebelum checkout.');
    }

    public function bayar(Request $request, int $id): View|RedirectResponse
    {
        $p = $this->pesananMilik($request, $id);
        $data = FormatPesanan::data($p);
        $bayar = $p->pembayaran->sortByDesc('id')->first();

        if ($p->status === 'dibatalkan' && $p->batas_bayar && $p->alasan_batal === 'Batas waktu bayar habis') {
            $keadaan = 'kedaluwarsa';
        } elseif ($p->status !== 'menunggu_pembayaran' || ! $bayar || ! in_array($bayar->metode, ['qris', 'transfer'], true)) {
            return redirect()->route('pelanggan.pesanan.detail', $p->id); // COD / sudah lunas / dibatalkan
        } else {
            $keadaan = $bayar->status; // menunggu | menunggu_verifikasi | ditolak
        }

        $bukti = $bayar?->bukti()->latest('id')->first();
        $pengaturan = Toko::pengaturan();

        return view('pelanggan.bayar', [
            'pengaturan' => $pengaturan,
            'keadaan' => $keadaan,
            'pesanan' => [
                'id' => $p->id,
                'no_faktur' => $p->no_faktur,
                'created_at' => $data['created_at'],
                'batas_bayar' => $data['batas_bayar'] ?? now()->toDateTimeString(),
                'total' => $p->total,
                'metode' => $bayar?->metode ?? 'transfer',
                'status_bayar' => $keadaan,
                'alasan_tolak' => $bayar?->alasan_tolak,
                'url_bukti' => $keadaan === 'menunggu_verifikasi' && $bukti ? route('pelanggan.bayar.bukti', [$p->id, $bukti->id]) : null,
                'url_qris' => $pengaturan['url_qris'],
            ],
            'sekarang' => now()->toDateTimeString(),
        ]);
    }

    public function unggahBukti(Request $request, int $id): RedirectResponse
    {
        $p = $this->pesananMilik($request, $id, muatRelasi: false);
        $request->validate(
            ['bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            ['bukti.required' => 'Pilih foto bukti bayar.', 'bukti.mimes' => 'Bukti harus gambar JPG, PNG, atau WEBP.', 'bukti.max' => 'Ukuran bukti maksimal 2 MB.']
        );

        // Disk local = storage/app/private (tidak bisa dibuka lewat URL publik); nama file acak dari store()
        $path = $request->file('bukti')->store('bukti-bayar', 'local');
        try {
            $this->service->unggahBukti($p, $path);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('pelanggan.bayar', $p->id)->with('status', 'Bukti bayar terkirim. Toko akan mengeceknya.');
    }

    /** File bukti milik pesanan pelanggan ini saja (bukan URL publik). */
    public function bukti(Request $request, int $id, int $bukti): StreamedResponse
    {
        $p = $this->pesananMilik($request, $id, muatRelasi: false);
        $b = BuktiBayar::whereKey($bukti)->whereHas('pembayaran', fn ($q) => $q->where('penjualan_id', $p->id))->firstOrFail();
        abort_unless(Storage::disk('local')->exists($b->file), 404);

        return Storage::disk('local')->response($b->file, null, ['Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function pesananMilik(Request $request, int $id, bool $muatRelasi = true): Penjualan
    {
        $query = fn () => Penjualan::where('pelanggan_id', $request->user()->id)->whereIn('kanal', ['online', 'manual'])
            ->when($muatRelasi, fn ($q) => $q->with(['detail', 'pembayaran', 'riwayatStatus']));

        $p = $query()->findOrFail($id);
        // Lewat batas bayar → dibatalkan saat itu juga (tidak menunggu scheduler), lalu dimuat ulang
        if ($p->status === 'menunggu_pembayaran' && $p->batas_bayar?->isPast() && $this->service->batalkanKedaluwarsa($p->id) > 0) {
            $p = $query()->findOrFail($id);
        }

        return $p;
    }
}
