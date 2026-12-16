<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Kategori;
use App\Models\Penjualan;
use App\Support\KatalogPelanggan;
use App\Support\StatusPesanan;
use App\Support\Toko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Halaman publik pelanggan (F1, F2, N2). Tamu boleh melihat; login baru diminta saat checkout. */
class KatalogController extends Controller
{
    public function beranda(Request $request): View
    {
        $user = $request->user();
        $berjalan = $user?->isPelanggan()
            ? Penjualan::where('pelanggan_id', $user->id)->whereIn('status', StatusPesanan::BERJALAN)
                ->latest('id')->first(['id', 'no_faktur', 'status', 'total'])
            : null;

        $terlaris = KatalogPelanggan::denganKolomUrut(KatalogPelanggan::query())
            ->orderByDesc('ada_stok')->orderByDesc('terjual')->orderBy('produk.nama')
            ->limit(8)->get();

        return view('pelanggan.beranda', [
            'banner' => Banner::tayang()->get()->map(fn (Banner $b) => [
                'id' => $b->id, 'judul' => $b->judul, 'tautan' => $b->tautan,
                'url_gambar' => Storage::disk('public')->url($b->gambar),
            ])->all(),
            'kategori' => $this->kategori(),
            'pengaturan' => Toko::pengaturan(),
            'terlaris' => $terlaris->map(fn ($p) => KatalogPelanggan::format($p))->all(),
            'pesananBerjalan' => $berjalan?->only(['id', 'no_faktur', 'status', 'total']),
        ]);
    }

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'urut' => ['nullable', 'string'],
        ]);
        $q = trim((string) ($data['q'] ?? ''));
        $urut = in_array($data['urut'] ?? null, ['terlaris', 'termurah', 'termahal', 'nama'], true) ? $data['urut'] : 'terlaris';

        $query = KatalogPelanggan::denganKolomUrut(KatalogPelanggan::query())
            ->when($data['kategori'] ?? null, fn ($b, $id) => $b->where('produk.kategori_id', $id))
            ->when($q !== '', function ($b) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $b->where(fn ($w) => $w->where('produk.nama', 'like', $like)->orWhere('produk.merek', 'like', $like)
                    ->orWhereHas('varian', fn ($v) => $v->where('aktif', true)->where(fn ($x) => $x->where('ukuran', 'like', $like)->orWhere('sku', $q))));
            })
            ->orderByDesc('ada_stok'); // produk habis selalu di bawah

        match ($urut) {
            'termurah' => $query->orderBy('harga_min'),
            'termahal' => $query->orderByDesc('harga_min'),
            'nama' => $query->orderBy('produk.nama'),
            default => $query->orderByDesc('terjual')->orderBy('produk.nama'),
        };

        $halaman = $query->orderBy('produk.id')->paginate(20)->withQueryString();

        return view('pelanggan.produk', [
            'kategori' => $this->kategori(),
            'produk' => $halaman->getCollection()->map(fn ($p) => KatalogPelanggan::format($p))->all(),
            'paginator' => $halaman,
        ]);
    }

    public function show(int $id): View
    {
        $produk = KatalogPelanggan::query()->findOrFail($id); // nonaktif / tidak ada → 404

        return view('pelanggan.produk-detail', [
            'produk' => KatalogPelanggan::format($produk),
            'kategori' => $produk->kategori_id ? Kategori::find($produk->kategori_id, ['id', 'nama', 'ikon'])?->toArray() : null,
        ]);
    }

    /** @return list<array{id: int, nama: string, ikon: string}> */
    private function kategori(): array
    {
        return Kategori::orderBy('nama')->get(['id', 'nama', 'ikon'])
            ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'ikon' => $k->ikon ?: 'shopping_basket'])->all();
    }
}
