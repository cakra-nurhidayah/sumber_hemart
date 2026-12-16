<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\TolakPembayaranRequest;
use App\Models\BuktiBayar;
use App\Models\Pembayaran;
use App\Services\PenjualanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Verifikasi bukti transfer/QRIS oleh owner (fungsi pembayaran, Hal terbuka #8: sekarang hanya owner). */
class VerifikasiController extends Controller
{
    public function index(): View
    {
        $antrean = Pembayaran::where('status', 'menunggu_verifikasi')
            ->whereIn('metode', ['qris', 'transfer'])
            ->with(['bukti' => fn ($q) => $q->latest('id'), 'penjualan.detail', 'penjualan.pelanggan:id,nama,no_hp'])
            ->orderBy('dibayar_pada')->orderBy('id') // yang paling lama menunggu di atas
            ->get();

        $item = $antrean->map(function (Pembayaran $b) {
            $p = $b->penjualan;
            $bukti = $b->bukti->first();
            $waktu = $b->dibayar_pada ?? $b->created_at;

            return [
                'pembayaran' => [
                    'id' => $b->id, 'penjualan_id' => $b->penjualan_id, 'metode' => $b->metode, 'jumlah' => $b->jumlah,
                    'status' => $b->status, 'dibayar_pada' => $waktu->toDateTimeString(), 'alasan_tolak' => $b->alasan_tolak,
                ],
                // URL lewat route owner (file bukti tidak publik). null = tidak ada file, view menampilkan peringatan
                'bukti_bayar' => ['file' => $bukti ? route('owner.verifikasi.bukti', $bukti) : null],
                'penjualan' => [
                    'no_faktur' => $p->no_faktur, 'pengambilan' => $p->pengambilan,
                    'nama_penerima' => $p->nama_penerima ?? $p->pelanggan?->nama, 'no_hp_penerima' => $p->no_hp_penerima ?? $p->pelanggan?->no_hp,
                    'alamat_antar' => $p->alamat_antar, 'subtotal' => $p->subtotal, 'ongkir' => $p->ongkir,
                    'potongan_poin' => $p->potongan_poin, 'total' => $p->total,
                ],
                'penjualan_detail' => $p->detail->map(fn ($d) => [
                    'nama_barang' => $d->nama_barang, 'nama_satuan' => $d->nama_satuan, 'jumlah' => $d->jumlah,
                    'harga' => $d->harga, 'subtotal' => $d->subtotal,
                ])->all(),
                'pengguna' => ['nama' => $p->pelanggan?->nama ?? $p->nama_penerima ?? '-', 'no_hp' => $p->pelanggan?->no_hp ?? $p->no_hp_penerima ?? '-'],
                'waktu_lalu' => $waktu->locale('id')->diffForHumans(),
            ];
        })->all();

        return view('owner.verifikasi', [
            'pembayaranAntrean' => $item,
            'hasUnreadNotifications' => count($item) > 0,
            'notifications' => collect($item)->take(3)->map(fn ($i) => [
                'judul' => ($i['pembayaran']['metode'] === 'qris' ? 'Pembayaran QRIS dari ' : 'Bukti transfer dari ').$i['pengguna']['nama'],
                'created_at' => $i['waktu_lalu'],
            ])->all(),
        ]);
    }

    public function setujui(Request $request, PenjualanService $service): RedirectResponse
    {
        abort_unless($request->user()->peran === 'owner', 403);
        $data = $request->validate(['pembayaran_id' => ['required', 'integer', 'exists:pembayaran,id']]);
        $bayar = $service->setujuiPembayaran(Pembayaran::findOrFail($data['pembayaran_id']), $request->user()->id);

        return redirect()->route('owner.verifikasi')
            ->with('sukses', 'Pembayaran '.$bayar->penjualan()->value('no_faktur').' disetujui. Pesanan masuk antrean kasir.');
    }

    public function tolak(TolakPembayaranRequest $request, PenjualanService $service): RedirectResponse
    {
        $bayar = $service->tolakPembayaran(Pembayaran::findOrFail($request->validated('pembayaran_id')), $request->user()->id, $request->validated('alasan_tolak'));

        return redirect()->route('owner.verifikasi')
            ->with('sukses', 'Bukti pembayaran '.$bayar->penjualan()->value('no_faktur').' ditolak. Pelanggan bisa mengunggah ulang.');
    }

    /** Tampilkan file bukti (disk local/private). Hanya owner lewat middleware grup. */
    public function bukti(BuktiBayar $bukti): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($bukti->file), 404);

        return Storage::disk('local')->response($bukti->file, null, ['Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
