<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MasukRequest;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MasukController extends Controller
{
    public function create(): View
    {
        return view('auth.masuk', ['waToko' => Pengaturan::nilai('wa_toko', '')]);
    }

    public function store(MasukRequest $request): RedirectResponse
    {
        $request->autentikasi();
        $request->session()->regenerate();

        return static::arahkanSesuaiPeran($request->user());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Owner → /owner, kasir → /kasir, pelanggan → halaman yang tadi diminta atau beranda. */
    public static function arahkanSesuaiPeran(User $pengguna): RedirectResponse
    {
        return match ($pengguna->peran) {
            User::PERAN_OWNER => redirect()->route('owner.dashboard'),
            User::PERAN_KASIR => redirect()->route('kasir.pos'),
            default => redirect()->intended(route('pelanggan.beranda')),
        };
    }
}
