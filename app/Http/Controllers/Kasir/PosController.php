<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\PenjualanKasirRequest;
use App\Models\Kategori;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Varian;
use App\Services\PenjualanService;
use App\Support\TokenForm;
use App\Support\Toko;
use App\Support\VarianKasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Throwable;

class PosController extends Controller
{
    /** Jumlah kartu di grid awal. Sisanya lewat endpoint cari (±2.000 varian tidak dikirim ke Blade). */
    private const GRID_AWAL = 30;

    public function __construct(private PenjualanService $penjualan) {}

    public function index(): View
    {
        return view('kasir.pos', [
            'hariIni' => today()->toDateString(),
            'kategori' => Kategori::orderBy('nama')->get(['id', 'nama'])->toArray(),
            'varianKasir' => $this->varianAwal(),
            'pengaturan' => [
                'nilai_poin_rupiah' => Pengaturan::angka('nilai_poin_rupiah', 1000),
                'minimal_tukar_poin' => Pengaturan::angka('minimal_tukar_poin', 8),
            ],
            'rekening' => [
                'bank' => Pengaturan::nilai('nama_bank', '—'),
                'nomor' => Pengaturan::nilai('no_rekening', '—'),
                'atas_nama' => Pengaturan::nilai('nama_pemilik_rekening', '—'),
            ],
            // Gambar QRIS toko dari Pengaturan (disk public); null kalau owner belum mengunggah
            'urlQris' => Toko::pengaturan()['url_qris'],
            'tokenForm' => TokenForm::buat(),
        ]);
    }

    public function store(PenjualanKasirRequest $request): RedirectResponse
    {
        $token = $request->validated('token_form');
        if (! TokenForm::pakai($token)) {
            // Klik dua kali / tombol back lalu kirim ulang: transaksi pertama sudah tersimpan, jangan potong stok lagi.
            return redirect()->route('kasir.pos')->withErrors(['token_form' => 'Transaksi ini sudah tersimpan sebelumnya. Cek di Riwayat sebelum mengulang.']);
        }

        try {
            $penjualan = $this->penjualan->buatDariKasir($request->dataTransaksi(), $request->user()->id);
        } catch (Throwable $e) {
            TokenForm::lepas($token); // keranjang yang sama boleh dikirim ulang setelah diperbaiki
            throw $e;
        }

        return redirect()->route('kasir.pos')->with('transaksiBaru', $this->ringkasSukses($penjualan));
    }

    /** Grid awal: varian terlaris 30 hari terakhir, dilengkapi varian terbaru kalau belum cukup. */
    private function varianAwal(): array
    {
        $terlaris = PenjualanDetail::query()
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
            ->where('penjualan.status', 'selesai')
            ->where('penjualan.created_at', '>=', now()->subDays(30))
            ->groupBy('penjualan_detail.varian_id')
            ->orderByRaw('SUM(penjualan_detail.jumlah_stok) DESC')
            ->limit(self::GRID_AWAL)
            ->pluck('penjualan_detail.varian_id')
            ->all();

        $varian = VarianKasir::query()->whereIn('id', $terlaris)->get()
            ->sortBy(fn (Varian $v) => array_search($v->id, $terlaris, true))
            ->values();

        if ($varian->count() < self::GRID_AWAL) {
            $tambahan = VarianKasir::query()
                ->whereNotIn('id', $varian->pluck('id'))
                ->latest('id')
                ->limit(self::GRID_AWAL - $varian->count())
                ->get();
            $varian = $varian->concat($tambahan);
        }

        return $varian->map(fn (Varian $v) => VarianKasir::data($v))->values()->all();
    }

    /** Data modal "Transaksi Berhasil" (flash). Tautan WA memakai signed URL struk digital, bukan ID mentah. */
    private function ringkasSukses(Penjualan $p): array
    {
        $p->load(['pembayaran:id,penjualan_id,metode,uang_diterima', 'pelanggan:id,nama,no_hp']);
        $bayar = $p->pembayaran->first();
        $noHp = $p->pelanggan?->no_hp;

        return [
            'id' => $p->id,
            'no_faktur' => $p->no_faktur,
            'total' => $p->total,
            'potongan_poin' => $p->potongan_poin,
            'metode' => $bayar->metode,
            'kembalian' => $bayar->metode === 'tunai' ? $bayar->uang_diterima - $p->total : 0,
            'url_struk' => route('kasir.struk', $p).'?cetak=1',
            'wa' => $noHp && str_starts_with($noHp, '08')
                ? 'https://wa.me/62'.substr($noHp, 1).'?text='.rawurlencode(
                    'Terima kasih sudah belanja di '.Pengaturan::nilai('nama_toko', 'Sumber Hemart').'. Struk belanja Anda: '
                    .URL::temporarySignedRoute('struk.digital', now()->addDays(30), $p))
                : null,
        ];
    }
}
