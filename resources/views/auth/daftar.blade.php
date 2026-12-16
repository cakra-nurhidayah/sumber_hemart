@extends('layouts.auth')

{{--
    Daftar pelanggan (A1): nama, nomor HP (unik), password. Peran selalu 'pelanggan' (diset server, bukan dari form).
    Member walk-in (A5) yang didaftarkan kasir belum punya password. Aktivasinya lewat owner (menu Pelanggan),
    BUKAN lewat form ini, supaya orang lain tidak bisa mengambil akun + poin hanya dengan mengetik nomor HP.
--}}

@php
    $input = 'w-full rounded-md border border-outline bg-white px-3 py-3 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Daftar — Sumber Hemart')

@section('content')
    <header class="flex flex-col gap-1">
        <h1 class="font-display text-headline-lg text-on-surface">Daftar Akun</h1>
        <p class="text-body-md text-on-surface-variant">Untuk belanja online dan mengumpulkan poin dari minyak jelantah.</p>
    </header>

    @if ($errors->any())
        <ul class="rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-md flex flex-col gap-0.5" role="alert">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('register') }}" id="form-daftar" class="flex flex-col gap-4">
        @csrf
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Nama lengkap</span>
            <input type="text" name="nama" required maxlength="100" autocomplete="name" autofocus value="{{ old('nama') }}" class="{{ $input }}">
        </label>
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Nomor HP (WhatsApp)</span>
            <input type="tel" name="no_hp" required maxlength="20" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" pattern="^(\+62|0)8[0-9]{7,12}$" value="{{ old('no_hp') }}" class="{{ $input }} tabular-nums">
            <span class="text-body-sm text-on-surface-variant">Dipakai untuk masuk dan dihubungi saat pesanan diantar.</span>
        </label>
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Password</span>
            <span class="relative">
                <input type="password" name="password" id="password-daftar" required minlength="8" autocomplete="new-password" class="{{ $input }} pr-11">
                <button type="button" data-toggle-password="password-daftar" class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1.5 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tampilkan password">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                </button>
            </span>
            <span class="text-body-sm text-on-surface-variant">Minimal 8 karakter.</span>
        </label>
        <label class="flex flex-col gap-1">
            <span class="text-label-md text-on-surface">Ulangi password</span>
            <input type="password" name="password_confirmation" id="password-ulang" required minlength="8" autocomplete="new-password" class="{{ $input }}">
        </label>
        <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-md bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Daftar</button>
    </form>

    <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
        <strong>Sudah jadi member di kasir toko?</strong> Nomor HP kamu sudah terdaftar, jadi tidak perlu daftar lagi. Hubungi toko untuk minta password, poinmu tetap ada.
    </p>
    <p class="text-center text-body-md text-on-surface-variant">
        Sudah punya akun? <a href="{{ route('login') }}" class="py-3 text-label-lg text-primary hover:underline">Masuk</a>
    </p>
@endsection

@push('scripts')
    <script>
        // Cocokkan password di klien (server tetap pakai rule `confirmed`)
        const ulang = document.getElementById('password-ulang');
        const cocokkan = () => ulang.setCustomValidity(ulang.value && ulang.value !== document.getElementById('password-daftar').value ? 'Password tidak sama.' : '');
        ulang.addEventListener('input', cocokkan);
        document.getElementById('password-daftar').addEventListener('input', cocokkan);
    </script>
@endpush
