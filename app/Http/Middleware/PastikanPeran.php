<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('peran:owner') atau 'peran:kasir,owner'. Dipasang setelah middleware 'auth'.
 * Akun yang dinonaktifkan owner langsung dikeluarkan walau sesinya masih ada.
 */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();

        if (! $pengguna || ! $pengguna->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['no_hp' => 'Akun tidak aktif. Hubungi owner.']);
        }

        abort_unless(in_array($pengguna->peran, $peran, true), 403, 'Halaman ini bukan untuk peran Anda.');

        return $next($request);
    }
}
