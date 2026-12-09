@extends('layouts.auth')

{{--
    Masuk (A2) untuk semua peran. Setelah login diarahkan sesuai peran: owner → /owner, kasir → /kasir,
    pelanggan → halaman yang tadi diminta (redirect()->intended) atau beranda.
    Route dinamai 'login' supaya middleware auth Laravel otomatis mengarah ke sini.
--}}

@php
    // DUMMY: nanti dari tabel pengaturan
    $waToko = $waToko ?? '0812-2000-1234';
    $linkWa = 'https://wa.me/62' . ltrim(preg_replace('/\D/', '', $waToko), '0') . '?text=' . rawurlencode('Halo Sumber Hemart, saya lupa password akun. Nomor HP saya: ');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2.5 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    // DUMMY: contoh pesan gagal → backend: $errors->first('no_hp')
    $pesanGagal = request()->boolean('gagal') ? 'Nomor HP atau password salah.' : null;
@endphp

@section('title', 'Masuk — Sumber Hemart')

@section('content')
    <header class="flex flex-col gap-1">
        <h1 class="font-display text-headline-lg text-primary-dark">Masuk</h1>
        <p class="text-body-md text-on-surface-variant">Pakai nomor HP yang kamu daftarkan.</p>
    </header>

    @if ($pesanGagal)
        <p class="rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-md" role="alert">{{ $pesanGagal }}</p>
    @endif

    {{-- TODO backend: action="{{ route('login') }}" (POST), throttle login --}}
    <form method="POST" action="#" data-form-auth class="flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-primary-dark">Nomor HP</span>
            <input type="tel" name="no_hp" required autocomplete="tel" inputmode="tel" maxlength="20" autofocus placeholder="08xxxxxxxxxx" value="{{ old('no_hp') }}" class="{{ $input }} tabular-nums">
        </label>
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-primary-dark">Password</span>
            <span class="relative">
                <input type="password" name="password" id="password-masuk" required autocomplete="current-password" class="{{ $input }} pr-11">
                <button type="button" data-toggle-password="password-masuk" class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1.5 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tampilkan password">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                </button>
            </span>
        </label>
        <div class="flex items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-body-md text-on-surface cursor-pointer">
                <input type="checkbox" name="ingat" value="1" class="w-4 h-4 accent-primary">
                Ingat saya
            </label>
            <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="text-label-md text-primary hover:underline">Lupa password?</a>
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Masuk</button>
    </form>

    <p class="text-center text-body-md text-on-surface-variant">
        Belum punya akun? <a href="{{ route('register') }}" class="text-label-lg text-primary hover:underline">Daftar</a>
    </p>
    <p class="text-center text-body-sm text-on-surface-variant">Lupa password? Hubungi toko lewat WhatsApp, owner akan mengatur ulang password kamu.</p>
@endsection
