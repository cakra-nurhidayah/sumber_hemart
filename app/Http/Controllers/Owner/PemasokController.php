<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PemasokRequest;
use App\Models\Pemasok;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PemasokController extends Controller
{
    public function index(): View
    {
        $pemasok = Pemasok::withCount(['barangMasuk', 'stokKeluar'])
            ->withMax('barangMasuk', 'tanggal')
            ->orderBy('nama')->orderBy('kontak')
            ->get();

        return view('owner.supplier', [
            'pemasok' => $pemasok->map(fn (Pemasok $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'kontak' => $p->kontak,
                'no_hp' => $p->no_hp,
                'alamat' => $p->alamat,
                'produk_dipasok' => $p->produk_dipasok,
                'cara_bayar' => $p->cara_bayar,
                'barang_masuk_count' => $p->barang_masuk_count,
                'stok_keluar_count' => $p->stok_keluar_count,
                'barang_masuk_max_tanggal' => $p->barang_masuk_max_tanggal,
                'url_update' => route('owner.supplier.update', $p),
                'url_hapus' => route('owner.supplier.destroy', $p),
            ])->all(),
        ]);
    }

    public function store(PemasokRequest $request): RedirectResponse
    {
        $pemasok = Pemasok::create($request->dataPemasok() + ['aktif' => true]);

        return redirect()->route('owner.supplier')->with('sukses', "Supplier {$pemasok->nama} ({$pemasok->kontak}) ditambahkan.");
    }

    public function update(PemasokRequest $request, Pemasok $pemasok): RedirectResponse
    {
        $pemasok->update($request->dataPemasok());

        return redirect()->route('owner.supplier')->with('sukses', "Supplier {$pemasok->nama} diperbarui.");
    }

    public function destroy(Pemasok $pemasok): RedirectResponse
    {
        // Ditolak dengan pesan ramah sebelum FK menolak dengan error SQL.
        if ($pemasok->barangMasuk()->exists() || $pemasok->stokKeluar()->exists()) {
            return redirect()->route('owner.supplier')->withErrors(['pemasok' => "Supplier {$pemasok->nama} sudah punya riwayat barang masuk/retur, jadi tidak bisa dihapus."]);
        }
        $pemasok->delete();

        return redirect()->route('owner.supplier')->with('sukses', "Supplier {$pemasok->nama} dihapus.");
    }
}
