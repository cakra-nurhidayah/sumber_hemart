@extends('layouts.auth')

{{--
    Masuk (A2) untuk semua peran. Setelah login diarahkan sesuai peran: owner → /owner, kasir → /kasir,
    pelanggan → halaman yang tadi diminta (redirect()->intended) atau beranda.
    Route dinamai 'login' supaya middleware auth Laravel otomatis mengarah ke sini.
--}}

@php
    // $waToko dari MasukController (pengaturan.wa_toko). Kosong → tautan WA tidak ditampilkan.
    $waToko = $waToko ?? '';
    $linkWa = $waToko !== '' ? 'https://wa.me/62' . ltrim(preg_replace('/\D/', '', $waToko), '0') . '?text=' . rawurlencode('Halo Sumber Hemart, saya lupa password akun. Nomor HP saya: ') : null;
    $input = 'w-full rounded-md border border-outline bg-white px-3 py-3 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $pesanGagal = $errors->first('no_hp') ?: $errors->first('password') ?: null;
@endphp

@section('title', 'Masuk — Sumber Hemart')

@section('content')
    <header class="flex flex-col gap-1">
        <h1 class="font-display text-headline-lg text-on-surface">Masuk</h1>
        <p class="text-body-md text-on-surface-variant">Pakai nomor HP yang kamu daftarkan.</p>
    </header>

    @if ($pesanGagal)
        <p class="rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-md" role="alert">{{ $pesanGagal }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Nomor HP</span>
            <input type="tel" name="no_hp" required autocomplete="tel" inputmode="tel" maxlength="20" autofocus placeholder="08xxxxxxxxxx" value="{{ old('no_hp') }}" class="{{ $input }} tabular-nums">
        </label>
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Password</span>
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
            @if ($linkWa)
                <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="py-3 -my-3 text-label-md text-primary hover:underline">Lupa password?</a>
            @endif
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-md bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Masuk</button>
    </form>

    <p class="text-center text-body-md text-on-surface-variant">
        Belum punya akun? <a href="{{ route('register') }}" class="py-3 text-label-lg text-primary hover:underline">Daftar</a>
    </p>
    <p class="text-center text-body-sm text-on-surface-variant">Lupa password? Hubungi toko{{ $linkWa ? ' lewat WhatsApp' : '' }}, owner akan mengatur ulang password kamu.</p>
@endsection
