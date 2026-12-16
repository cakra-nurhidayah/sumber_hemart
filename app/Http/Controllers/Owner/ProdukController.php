<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ProdukRequest;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Varian;
use App\Services\ProdukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function __construct(private ProdukService $produkService) {}

    /** Kelola Produk: satu baris = satu varian, cari nama/merek/ukuran/SKU/barcode, filter kategori. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->integer('kategori_id') ?: null;

        $paginasi = Varian::query()
            ->with(['produk', 'satuan' => fn ($s) => $s->orderByDesc('utama')->orderBy('isi'), 'barcode'])
            ->when($kategoriId, fn ($query) => $query->whereHas('produk', fn ($p) => $p->where('kategori_id', $kategoriId)))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w
                    ->where('sku', 'like', $like)
                    ->orWhere('ukuran', 'like', $like)
                    ->orWhereHas('produk', fn ($p) => $p->where('nama', 'like', $like)->orWhere('merek', 'like', $like))
                    ->orWhereHas('barcode', fn ($b) => $b->where('kode', $q)));
            })
            ->orderBy(Produk::select('nama')->whereColumn('produk.id', 'varian.produk_id'))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('owner.produk', [
            'kategori' => $this->daftarKategori(),
            'varian' => $paginasi->getCollection()->map(fn (Varian $v) => [
                'id' => $v->id,
                'produk_id' => $v->produk_id,
                'sku' => $v->sku,
                'ukuran' => $v->ukuran,
                'stok' => $v->stok,
                'stok_minimum' => $v->stok_minimum,
                'aktif' => $v->aktif && $v->produk->aktif,
                'produk' => ['nama' => $v->produk->nama, 'merek' => $v->produk->merek, 'kategori_id' => $v->produk->kategori_id],
                'satuan' => $v->satuan->map(fn ($s) => ['nama' => $s->nama, 'isi' => $s->isi, 'harga' => $s->harga, 'utama' => (int) $s->utama])->all(),
                'barcode' => $v->barcode->pluck('kode')->all(),
            ])->all(),
            'paginasi' => $paginasi,
            'jumlahProduk' => Produk::count(),
            'jumlahVarian' => Varian::count(),
            'q' => $q,
            'kategoriId' => $kategoriId,
        ]);
    }

    public function create(): View
    {
        return view('owner.produk-tambah', [
            'kategori' => $this->daftarKategori(),
            'opsiSatuan' => ProdukRequest::OPSI_SATUAN,
            'varianAwal' => $this->varianDariOld(collect()),
        ]);
    }

    public function store(ProdukRequest $request): RedirectResponse
    {
        $produk = $this->produkService->simpan($request->validated(), $request->file('foto'));

        return redirect()->route('owner.produk', ['q' => $produk->nama])
            ->with('sukses', "Produk {$produk->nama} tersimpan. Isi stok awal lewat Barang Masuk atau Stock Opname.");
    }

    public function edit(Produk $produk): View
    {
        $produk->load(['varian' => fn ($v) => $v->orderBy('id'), 'varian.satuan' => fn ($s) => $s->orderByDesc('utama')->orderBy('id'), 'varian.satuan.barcode']);

        $varianTersimpan = $produk->varian->map(fn (Varian $v) => [
            'id' => $v->id,
            'ukuran' => $v->ukuran,
            'sku' => $v->sku,
            'stok' => $v->stok,
            'stok_minimum' => $v->stok_minimum,
            'berat_gram' => $v->berat_gram,
            'harga_beli' => $v->harga_beli,
            'aktif' => (int) $v->aktif,
            'satuan' => $v->satuan->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'isi' => $s->isi,
                'harga' => $s->harga,
                'utama' => (int) $s->utama,
                'aktif' => (int) $s->aktif,
                'barcode' => $s->barcode->sortBy('id')->first()?->kode,
            ])->all(),
        ])->keyBy('id');

        $adaOld = old('nama') !== null;

        return view('owner.produk-edit', [
            'kategori' => $this->daftarKategori(),
            'opsiSatuan' => ProdukRequest::OPSI_SATUAN,
            'produk' => [
                'id' => $produk->id,
                'nama' => $adaOld ? old('nama') : $produk->nama,
                'merek' => $adaOld ? old('merek') : $produk->merek,
                'kategori_id' => (int) ($adaOld ? old('kategori_id') : $produk->kategori_id),
                'foto' => $produk->foto,
                'aktif' => (int) ($adaOld ? old('aktif') : $produk->aktif),
                'varian' => $adaOld ? $this->varianDariOld($varianTersimpan) : $varianTersimpan->values()->all(),
            ],
            'urlFoto' => $produk->foto ? Storage::disk('public')->url($produk->foto) : null,
        ]);
    }

    public function update(ProdukRequest $request, Produk $produk): RedirectResponse
    {
        $this->produkService->simpan($request->validated(), $request->file('foto'), $produk);

        return redirect()->route('owner.produk.edit', $produk)->with('sukses', 'Perubahan produk tersimpan.');
    }

    private function daftarKategori(): array
    {
        return Kategori::orderBy('nama')->get(['id', 'nama'])->toArray();
    }

    /**
     * Isi ulang form dari old input setelah validasi gagal, supaya owner tidak mengetik ulang.
     * Stok & harga beli varian tersimpan tetap diambil dari database (hanya tampilan).
     */
    private function varianDariOld(Collection $tersimpan): array
    {
        $old = old('varian');
        if (! is_array($old)) {
            return [['ukuran' => '', 'sku' => '', 'stok_minimum' => '', 'berat_gram' => '', 'satuan' => [['nama' => 'eceran', 'isi' => 1]]]];
        }

        return collect($old)->filter(fn ($v) => is_array($v))->map(function (array $v) use ($tersimpan) {
            $lama = isset($v['id']) ? $tersimpan->get((int) $v['id']) : null;

            return [
                'id' => $lama['id'] ?? null,
                'ukuran' => $v['ukuran'] ?? '',
                'sku' => $v['sku'] ?? '',
                'stok' => $lama['stok'] ?? 0,
                'stok_minimum' => $v['stok_minimum'] ?? '',
                'berat_gram' => $v['berat_gram'] ?? '',
                'harga_beli' => $lama['harga_beli'] ?? null,
                'aktif' => (int) ($v['aktif'] ?? 1),
                'satuan' => collect($v['satuan'] ?? [])->filter(fn ($s) => is_array($s))->map(fn (array $s) => [
                    'id' => $lama && isset($s['id']) ? (int) $s['id'] : null,
                    'nama' => $s['nama'] ?? 'eceran',
                    'isi' => $s['isi'] ?? 1,
                    'harga' => ($h = preg_replace('/\D/', '', (string) ($s['harga'] ?? ''))) === '' ? null : (int) $h,
                    'utama' => (int) ($s['utama'] ?? 0),
                    'aktif' => (int) ($s['aktif'] ?? 1),
                    'barcode' => $s['barcode'] ?? '',
                ])->values()->all(),
            ];
        })->values()->all();
    }
}
