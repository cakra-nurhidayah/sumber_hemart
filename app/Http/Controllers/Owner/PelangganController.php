<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\AturPasswordRequest;
use App\Http\Requests\Owner\KoreksiPoinRequest;
use App\Models\User;
use App\Services\PoinService;
use App\Support\TokenForm;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** Daftar pelanggan + atur password (lupa password, aktivasi member walk-in A5) + koreksi poin, khusus owner. */
class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 100)) : '';
        $belum = $request->query('status') === 'belum';

        $paginator = User::where('peran', User::PERAN_PELANGGAN)
            ->when($belum, fn ($w) => $w->whereNull('password'))
            ->when($q !== '', function ($w) use ($q) {
                // Dicari sebagai nomor HP hanya kalau isinya memang nomor ("Budi 2" = nama)
                $angka = preg_match('/^[\d\s+\-()]+$/', $q) ? preg_replace('/\D/', '', $q) : '';
                $angka = str_starts_with($angka, '62') ? '0'.substr($angka, 2) : $angka;
                $w->where(fn ($s) => $s->where('nama', 'like', '%'.addcslashes($q, '%_\\').'%')
                    ->when($angka !== '', fn ($s) => $s->orWhere('no_hp', 'like', "%{$angka}%")));
            })
            ->orderBy('nama')->orderBy('id')
            ->paginate(20)->withQueryString();

        return view('owner.pelanggan', [
            'q' => $q,
            'belum' => $belum,
            'minimalTukar' => Toko::pengaturan()['minimal_tukar_poin'],
            'tokenForm' => TokenForm::buat(),
            'paginator' => $paginator,
            'hitung' => [
                'semua' => User::where('peran', User::PERAN_PELANGGAN)->count(),
                'belum' => User::where('peran', User::PERAN_PELANGGAN)->whereNull('password')->count(),
            ],
            // Hash password tidak pernah dikirim ke view, cukup tanda sudah/belum punya
            'pelanggan' => $paginator->getCollection()->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->nama,
                'no_hp' => $u->no_hp,
                'saldo_poin' => $u->saldo_poin,
                'punya_password' => $u->password !== null,
            ])->all(),
        ]);
    }

    public function koreksiPoin(KoreksiPoinRequest $request, User $pengguna, PoinService $layanan): RedirectResponse
    {
        $data = $request->validated();
        $kembali = redirect()->back(fallback: route('owner.pelanggan'));
        if (! TokenForm::pakai($data['token_form'])) {
            return $kembali; // klik ganda: yang pertama sudah tercatat
        }

        try {
            $m = $layanan->koreksi($pengguna->id, $data['arah'] === 'tambah' ? (int) $data['poin'] : -(int) $data['poin'], $data['alasan'], $request->user()->id);
        } catch (Throwable $e) {
            TokenForm::lepas($data['token_form']);
            throw $e;
        }

        return $kembali->with('sukses', "Poin {$pengguna->nama} dikoreksi ".($m->poin > 0 ? '+' : '−').abs($m->poin).". Saldo sekarang {$m->saldo_akhir} poin.");
    }

    public function password(AturPasswordRequest $request, User $pengguna): RedirectResponse
    {
        DB::transaction(function () use ($request, $pengguna) {
            // remember_token baru → cookie "Ingat saya" lama tidak berlaku
            $pengguna->forceFill(['password' => $request->validated('password'), 'remember_token' => Str::random(60)])->save();
            // Keluarkan dari semua perangkat (driver session database)
            DB::table('sessions')->where('user_id', $pengguna->id)->delete();
        });

        $pesan = "Password {$pengguna->nama} tersimpan. Kirim password barunya ke {$pengguna->no_hp}.";

        return $pengguna->peran === User::PERAN_KASIR
            ? redirect()->to(route('owner.pengaturan').'#akun-staf')->with('sukses', $pesan)
            : redirect()->back(fallback: route('owner.pelanggan'))->with('sukses', $pesan);
    }
}
