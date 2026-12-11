<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\AlamatRequest;
use App\Models\Alamat;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Akun & Alamat (A3, G1). Semua aksi alamat lewat auth()->user()->alamat(), jadi ID alamat orang lain → 404.
 * Alamat di luar area antar tetap boleh disimpan (hanya bisa ambil di toko) [Asumsi].
 */
class AkunController extends Controller
{
    public const MAKS_ALAMAT = 5;

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('pelanggan.akun', [
            'pelanggan' => ['nama' => $user->nama, 'no_hp' => $user->no_hp, 'saldo_poin' => $user->saldo_poin],
            'alamat' => $user->alamat()->orderByDesc('utama')->orderBy('id')->get()->map(fn (Alamat $a) => self::formatAlamat($a))->all(),
            'pengaturan' => Toko::pengaturan(),
            'maksAlamat' => self::MAKS_ALAMAT,
        ]);
    }

    public function store(AlamatRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            // Kunci baris pengguna supaya dua submit bersamaan tidak melewati batas jumlah alamat
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->first();
            if ($user->alamat()->count() >= self::MAKS_ALAMAT) {
                abort(back()->withErrors(['alamat' => 'Maksimal '.self::MAKS_ALAMAT.' alamat. Hapus salah satu dulu.']));
            }
            $utama = $request->boolean('utama') || ! $user->alamat()->exists();
            $alamat = $user->alamat()->create($request->dataAlamat() + ['utama' => false]);
            if ($utama) {
                $this->jadikanUtama($user->id, $alamat->id);
            }
        });

        return $this->kembali($request, 'Alamat tersimpan.');
    }

    public function update(AlamatRequest $request, int $alamat): RedirectResponse
    {
        $a = $request->user()->alamat()->findOrFail($alamat);
        DB::transaction(function () use ($request, $a) {
            $a->update($request->dataAlamat());
            if ($request->boolean('utama') && ! $a->utama) {
                $this->jadikanUtama($a->pengguna_id, $a->id);
            }
        });

        return $this->kembali($request, 'Alamat diperbarui.');
    }

    public function utama(Request $request, int $alamat): RedirectResponse
    {
        $a = $request->user()->alamat()->findOrFail($alamat);
        DB::transaction(fn () => $this->jadikanUtama($a->pengguna_id, $a->id));

        return back()->with('status', "\"{$a->label}\" jadi alamat utama.");
    }

    public function destroy(Request $request, int $alamat): RedirectResponse
    {
        $a = $request->user()->alamat()->findOrFail($alamat);
        if ($a->utama) {
            return back()->withErrors(['alamat' => 'Alamat utama tidak bisa dihapus. Jadikan alamat lain utama dulu.']);
        }
        $a->delete(); // pesanan lama menyimpan snapshot alamat, jadi aman dihapus

        return back()->with('status', "Alamat \"{$a->label}\" dihapus.");
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Password sekarang salah.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Ulangi password baru tidak sama.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password berhasil diubah.');
    }

    /** @return array<string, mixed> */
    public static function formatAlamat(Alamat $a): array
    {
        return [
            'id' => $a->id,
            'label' => $a->label,
            'nama_penerima' => $a->nama_penerima,
            'no_hp_penerima' => $a->no_hp_penerima,
            'alamat_lengkap' => $a->alamat_lengkap,
            'lat' => $a->lat !== null ? (float) $a->lat : null,
            'lng' => $a->lng !== null ? (float) $a->lng : null,
            'utama' => $a->utama,
        ];
    }

    private function jadikanUtama(int $penggunaId, int $alamatId): void
    {
        Alamat::where('pengguna_id', $penggunaId)->update(['utama' => false]);
        Alamat::whereKey($alamatId)->where('pengguna_id', $penggunaId)->update(['utama' => true]);
    }

    private function kembali(AlamatRequest $request, string $pesan): RedirectResponse
    {
        return ($request->input('kembali') === 'checkout' ? redirect()->route('pelanggan.checkout') : redirect()->route('pelanggan.akun'))
            ->with('status', $pesan);
    }
}
