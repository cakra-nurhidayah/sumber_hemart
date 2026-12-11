<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        $kategori = Kategori::withCount('produk')->orderBy('nama')->get(['id', 'nama', 'slug', 'ikon']);

        return view('owner.kategori', [
            'kategori' => $kategori->map(fn (Kategori $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'slug' => $k->slug,
                'ikon' => $k->ikon,
                'produk_count' => $k->produk_count,
                'url_update' => route('owner.kategori.update', $k),
                'url_hapus' => route('owner.kategori.destroy', $k),
            ])->all(),
            'opsiIkon' => KategoriRequest::OPSI_IKON,
        ]);
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        try {
            $kategori = Kategori::create($request->dataKategori());
        } catch (UniqueConstraintViolationException) {
            return $this->slugBentrok();
        }

        return redirect()->route('owner.kategori')->with('sukses', "Kategori {$kategori->nama} ditambahkan.");
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        try {
            $kategori->update($request->dataKategori());
        } catch (UniqueConstraintViolationException) {
            return $this->slugBentrok();
        }

        return redirect()->route('owner.kategori')->with('sukses', "Kategori {$kategori->nama} diperbarui.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        // FK produk.kategori_id itu nullOnDelete: tanpa cek ini produk diam-diam kehilangan kategori.
        if ($kategori->produk()->exists()) {
            return redirect()->route('owner.kategori')->withErrors(['kategori' => "Kategori {$kategori->nama} masih punya produk. Pindahkan produknya ke kategori lain dulu."]);
        }
        $kategori->delete();

        return redirect()->route('owner.kategori')->with('sukses', "Kategori {$kategori->nama} dihapus.");
    }

    /** Dua simpan bersamaan dengan nama sama: rule unique lolos, tapi index unique di DB menolak. */
    private function slugBentrok(): RedirectResponse
    {
        return back()->withInput()->withErrors(['nama' => 'Sudah ada kategori dengan nama ini. Pakai nama lain.']);
    }
}
