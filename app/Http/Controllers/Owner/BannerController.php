<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Banner promosi (N1). Status (tayang/terjadwal/selesai/nonaktif) dihitung, tidak disimpan. */
class BannerController extends Controller
{
    public function index(): View
    {
        $banner = Banner::with('pembuat:id,nama')->orderBy('urutan')->orderBy('id')->get();

        return view('owner.banner', [
            'hariIni' => today()->toDateString(),
            'banner' => $banner->map(fn (Banner $b) => [
                'id' => $b->id,
                'judul' => $b->judul,
                'gambar' => $b->gambar,
                'url_gambar' => Storage::disk('public')->url($b->gambar),
                'tautan' => $b->tautan,
                'urutan' => $b->urutan,
                'aktif' => $b->aktif,
                'mulai_tayang' => $b->mulai_tayang->toDateString(),
                'selesai_tayang' => $b->selesai_tayang?->toDateString(),
                'dibuat_oleh_nama' => $b->pembuat?->nama ?? '-',
                'updated_at' => $b->updated_at->toDateTimeString(),
                'url_update' => route('owner.banner.update', $b),
                'url_aktif' => route('owner.banner.aktif', $b),
                'url_hapus' => route('owner.banner.destroy', $b),
            ])->all(),
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $path = $request->file('gambar')->store('banner', 'public'); // nama acak

        try {
            $banner = new Banner($request->safe()->except('gambar'));
            $banner->gambar = $path;
            $banner->dibuat_oleh = $request->user()->id;
            $banner->save();
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()->route('owner.banner')->with('sukses', "Banner \"{$banner->judul}\" tersimpan.");
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $gambarLama = $banner->gambar;
        $gambarBaru = $request->file('gambar')?->store('banner', 'public');

        try {
            $banner->fill($request->safe()->except('gambar'));
            if ($gambarBaru) {
                $banner->gambar = $gambarBaru;
            }
            $banner->save();
        } catch (\Throwable $e) {
            if ($gambarBaru) {
                Storage::disk('public')->delete($gambarBaru);
            }
            throw $e;
        }
        if ($gambarBaru) {
            Storage::disk('public')->delete($gambarLama); // setelah DB menunjuk file baru
        }

        return redirect()->route('owner.banner')->with('sukses', "Banner \"{$banner->judul}\" diperbarui.");
    }

    public function aktif(Banner $banner): RedirectResponse
    {
        $banner->update(['aktif' => ! $banner->aktif]);

        return redirect()->route('owner.banner')->with('sukses', "Banner \"{$banner->judul}\" ".($banner->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $gambar = $banner->gambar;
        $banner->delete();
        Storage::disk('public')->delete($gambar);

        return redirect()->route('owner.banner')->with('sukses', "Banner \"{$banner->judul}\" dihapus permanen.");
    }
}
