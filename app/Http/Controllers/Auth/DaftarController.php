<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DaftarRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DaftarController extends Controller
{
    public function create(): View
    {
        return view('auth.daftar');
    }

    public function store(DaftarRequest $request): RedirectResponse
    {
        try {
            $user = new User($request->safe()->only(['nama', 'no_hp', 'password']));
            $user->forceFill(['peran' => User::PERAN_PELANGGAN, 'aktif' => true])->save();
        } catch (UniqueConstraintViolationException) {
            // Dua pendaftaran nomor yang sama hampir bersamaan: yang kalah dapat pesan biasa
            throw ValidationException::withMessages(['no_hp' => 'Nomor HP ini sudah terdaftar. Silakan masuk.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Keranjang tamu tetap di session, jadi bisa langsung lanjut checkout
        return redirect()->intended(route('pelanggan.beranda'))->with('status', 'Akun berhasil dibuat. Selamat berbelanja!');
    }
}
