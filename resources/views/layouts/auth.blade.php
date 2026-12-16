<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk — Sumber Hemart')</title>
    @include('layouts.partials.aset-head')
</head>
{{-- Layout halaman Masuk / Daftar (A1, A2). Dipakai semua peran: owner, kasir, pelanggan. --}}
<body class="bg-white text-on-surface font-body antialiased">
    <div class="min-h-dvh lg:grid lg:grid-cols-2">
        {{-- Panel merek: laptop saja --}}
        <aside class="hidden lg:flex relative overflow-hidden bg-primary-dark text-white flex-col justify-center gap-8 px-12 xl:px-20 py-12">
            <span class="absolute -top-28 -right-28 w-72 h-72 rounded-full border-[28px] border-accent/90" aria-hidden="true"></span>
            <span class="absolute -bottom-36 -left-24 w-80 h-80 rounded-full bg-primary" aria-hidden="true"></span>
            <span class="relative self-start bg-white rounded-lg px-6 py-4">
                <img src="{{ asset('images/logo-sumber-hemart.png') }}" alt="Sumber Hemart" width="480" height="182" class="h-20 w-auto">
            </span>
            <p class="relative font-display text-display-md">Belanja mudah,<br>hidup lebih hemat</p>
            <ul class="relative flex flex-col gap-4 text-body-lg">
                @foreach ([
                    ['local_shipping', 'Diantar ke rumah atau ambil di toko'],
                    ['payments', 'Bayar COD, transfer, atau QRIS'],
                    ['water_drop', 'Tukar minyak jelantah jadi poin'],
                ] as [$ikon, $teks])
                    <li class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-white/15 text-accent flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $ikon }}</span>
                        </span>
                        {{ $teks }}
                    </li>
                @endforeach
            </ul>
        </aside>

        <main class="min-h-dvh flex flex-col items-center justify-center gap-6 px-4 py-8">
            <a href="{{ route('pelanggan.beranda') }}" class="lg:hidden">
                <img src="{{ asset('images/logo-sumber-hemart.png') }}" alt="Sumber Hemart" width="480" height="182" class="h-18 w-auto">
            </a>

            <section class="w-full max-w-md bg-white rounded-lg border border-outline-variant shadow-card p-5 sm:p-8 flex flex-col gap-5">
                @yield('content')
            </section>

            <a href="{{ route('pelanggan.beranda') }}" class="py-2 -my-2 inline-flex items-center gap-1 text-label-lg text-primary hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                Lihat produk tanpa masuk
            </a>
        </main>
    </div>

    <script>
        // Tampilkan / sembunyikan password
        document.querySelectorAll('[data-toggle-password]').forEach((b) => b.addEventListener('click', function () {
            const input = document.getElementById(b.dataset.togglePassword);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            b.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            b.querySelector('.material-symbols-outlined').textContent = tampil ? 'visibility_off' : 'visibility';
        }));
    </script>
    @stack('scripts')
</body>
</html>
