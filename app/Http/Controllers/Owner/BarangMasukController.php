<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\BarangMasukRequest;
use App\Models\BarangMasuk;
use App\Models\Pemasok;
use App\Models\Varian;
use App\Services\StokService;
use App\Support\TokenForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BarangMasukController extends Controller
{
    public function __construct(private StokService $stok) {}

    public function index(): View
    {
        $riwayat = BarangMasuk::with(['pemasok:id,nama', 'pembuat:id,nama', 'detail.varian.produk:id,nama'])
            ->latest('tanggal')->latest('id')->limit(10)->get();

        return view('owner.barang-masuk', [
            'pemasok' => Pemasok::where('aktif', true)->orderBy('nama')->orderBy('kontak')->get(['id', 'nama', 'kontak', 'no_hp'])->toArray(),
            'varianCari' => [], // pencarian lewat endpoint JSON owner.varian.cari
            'barisAwal' => $this->barisDariOld(),
            'tokenForm' => TokenForm::buat(),
            'riwayatBarangMasuk' => $riwayat->map(fn (BarangMasuk $bm) => [
                'id' => $bm->id,
                'tanggal' => $bm->tanggal->toDateString(),
                'pemasok_nama' => $bm->pemasok->nama,
                'dibuat_oleh_nama' => $bm->pembuat?->nama ?? '-',
                'catatan' => $bm->catatan,
                'detail' => $bm->detail->map(fn ($d) => [
                    'nama' => $d->varian->produk->nama,
                    'ukuran' => $d->varian->ukuran ?? '',
                    'jumlah' => $d->jumlah,
                    'harga_beli' => $d->harga_beli,
                ])->all(),
            ])->all(),
        ]);
    }

    public function store(BarangMasukRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! TokenForm::pakai($data['token_form'])) {
            return redirect()->route('owner.barang-masuk')->withErrors(['token_form' => 'Barang masuk ini sudah tersimpan (form terkirim dua kali).']);
        }

        try {
            $barangMasuk = DB::transaction(function () use ($data, $request) {
                $bm = BarangMasuk::create([
                    'pemasok_id' => $data['pemasok_id'],
                    'dibuat_oleh' => $request->user()->id,
                    'tanggal' => $data['tanggal'],
                    'catatan' => $data['catatan'] ?? null,
                ]);
                $bm->detail()->createMany(array_map(fn ($d) => [
                    'varian_id' => $d['varian_id'],
                    'jumlah' => $d['jumlah'],
                    'harga_beli' => $d['harga_beli'],
                ], $data['detail']));

                $this->stok->ubah(
                    array_column($data['detail'], 'jumlah', 'varian_id'),
                    'masuk',
                    $request->user()->id,
                    'barang_masuk',
                    $bm->id,
                    $data['catatan'] ?? null,
                    array_column($data['detail'], 'harga_beli', 'varian_id'),
                );

                return $bm;
            });
        } catch (\Throwable $e) {
            TokenForm::lepas($data['token_form']);
            throw $e;
        }

        $totalPcs = array_sum(array_column($data['detail'], 'jumlah'));

        return redirect()->route('owner.barang-masuk')
            ->with('sukses', 'Barang masuk tersimpan: '.number_format($totalPcs, 0, ',', '.').' pcs dari '.count($data['detail']).' produk. Stok sudah bertambah.');
    }

    /** Baris yang sudah dipilih dikembalikan ke form kalau validasi gagal. */
    private function barisDariOld(): array
    {
        $old = old('detail');
        if (! is_array($old)) {
            return [];
        }
        $varian = Varian::with('produk:id,nama', 'barcode')->whereIn('id', array_filter(array_map(fn ($d) => (int) ($d['varian_id'] ?? 0), $old)))->get()->keyBy('id');

        return collect($old)->map(function ($d) use ($varian) {
            $v = $varian->get((int) ($d['varian_id'] ?? 0));

            return $v ? [
                'id' => $v->id, 'nama' => $v->produk->nama, 'ukuran' => $v->ukuran ?? '', 'sku' => $v->sku,
                'barcode' => $v->barcode->pluck('kode')->all(), 'stok' => $v->stok, 'harga_beli' => $v->harga_beli,
                'jumlah' => (int) ($d['jumlah'] ?? 1),
                'harga_isi' => (int) preg_replace('/\D/', '', (string) ($d['harga_beli'] ?? '')) ?: null,
            ] : null;
        })->filter()->values()->all();
    }
}
