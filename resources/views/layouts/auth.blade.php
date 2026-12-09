<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk — Sumber Hemart')</title>
    @include('layouts.partials.aset-head')
</head>
{{-- Layout halaman Masuk / Daftar (A1, A2). Dipakai semua peran: owner, kasir, pelanggan. --}}
<body class="bg-mint text-on-surface font-body antialiased">
    <main class="min-h-dvh flex flex-col items-center justify-center gap-6 px-4 py-8">
        <a href="{{ route('pelanggan.beranda') }}" class="flex items-center gap-2">
            <span class="w-11 h-11 rounded-md bg-accent text-on-accent flex items-center justify-center">
                <span class="material-symbols-outlined text-[26px]" aria-hidden="true">storefront</span>
            </span>
            <span class="font-display text-headline-lg text-primary-dark">Sumber Hemart</span>
        </a>

        <section class="w-full max-w-sm bg-white rounded-lg shadow-card p-6 flex flex-col gap-5">
            @yield('content')
        </section>

        <a href="{{ route('pelanggan.beranda') }}" class="inline-flex items-center gap-1 text-label-lg text-primary hover:underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            Lihat produk tanpa masuk
        </a>
    </main>

    <script>
        // Tampilkan / sembunyikan password
        document.querySelectorAll('[data-toggle-password]').forEach((b) => b.addEventListener('click', function () {
            const input = document.getElementById(b.dataset.togglePassword);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            b.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            b.querySelector('.material-symbols-outlined').textContent = tampil ? 'visibility_off' : 'visibility';
        }));
        // Form tampilan saja
        document.querySelectorAll('form[data-form-auth]').forEach((f) => f.addEventListener('submit', function (e) {
            if (!f.checkValidity()) return;
            if (f.getAttribute('action') === '#') {
                e.preventDefault();
                alert('Tampilan saja: login & pendaftaran dibuat di MODE BACKEND.');
            }
        }));
    </script>
    @stack('scripts')
</body>
</html>
