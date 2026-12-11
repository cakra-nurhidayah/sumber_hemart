<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kasir — Sumber Hemart')</title>

    @include('layouts.partials.aset-head')

    @stack('styles')
</head>
{{--
    Layout kasir. Tablet/komputer landscape (lg+): rail ikon hijau di kiri. HP & tablet portrait: nav bawah 4 menu.
    Section: title, active_nav, pesanan_baru (badge), content. Halaman POS mengatur tinggi layarnya sendiri.
--}}
<body class="bg-mint text-on-surface font-body antialiased">
    @php
        $activeNav = trim($__env->yieldContent('active_nav', 'kasir'));
        // $pesananBaru dan $namaKasir dari View Composer (AppServiceProvider), diteruskan halaman lewat @extends
        $pesananBaru = (int) ($pesananBaru ?? trim($__env->yieldContent('pesanan_baru', '0')));
        $menuKasir = include resource_path('views/kasir/partials/menu-kasir.php');

        $namaKasir = $namaKasir ?? (auth()->user()?->nama ?? 'Kasir');
        $inisialKasir = collect(preg_split('/\s+/', trim($namaKasir)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    @endphp

    <div class="min-h-dvh flex lg:pl-20">
        {{-- ================= Rail (lg+) ================= --}}
        <aside aria-label="Navigasi kasir" class="hidden lg:flex fixed inset-y-0 left-0 z-30 w-20 flex-col items-center gap-2 bg-primary-dark text-white py-4 print:hidden">
            <span class="w-11 h-11 rounded-md bg-accent text-on-accent flex items-center justify-center mb-3" title="Sumber Hemart">
                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">storefront</span>
            </span>

            <nav class="flex-1 w-full">
                <ul class="flex flex-col items-center gap-1 px-2">
                    @foreach ($menuKasir as $item)
                        @php
                            $aktif = $activeNav === $item['key'];
                            $belumAda = $item['href'] === null;
                            $badge = $item['key'] === 'pesanan' ? $pesananBaru : 0;
                        @endphp
                        <li class="w-full">
                            <a
                                href="{{ $item['href'] ?? '#' }}"
                                @if ($aktif) aria-current="page" @endif
                                @if ($belumAda) aria-disabled="true" title="Halaman belum dibuat" @endif
                                class="relative w-full flex flex-col items-center gap-1 rounded-md px-1 py-2.5 text-center transition-colors duration-state-change ease-state-change
                                    {{ $aktif ? 'bg-primary shadow-active text-white' : ($belumAda ? 'text-white/50 cursor-not-allowed' : 'text-white/80 hover:bg-white/10 hover:text-white') }}"
                            >
                                <span class="material-symbols-outlined text-[24px]" @if ($aktif) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">{{ $item['icon'] }}</span>
                                <span class="text-label-sm leading-tight">{{ $item['label'] }}</span>
                                @if ($badge > 0)
                                    <x-owner.status-badge variant="accent" size="xs" class="absolute top-1 right-2" data-badge-pesanan>{{ $badge }}</x-owner.status-badge>
                                @endif
                                @if ($belumAda)
                                    <span class="text-[10px] leading-none text-accent">Segera</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex flex-col items-center gap-2 px-2">
                <span class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center text-label-md" title="{{ $namaKasir }} (Kasir)">{{ $inisialKasir }}</span>
                <form method="POST" action="{{ route('logout') }}" class="form-keluar">
                    @csrf
                    <button type="submit" class="flex flex-col items-center gap-0.5 rounded-md px-2 py-1.5 text-white/80 hover:bg-white/10 hover:text-white transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">logout</span>
                        <span class="text-label-sm">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col pb-16 lg:pb-0">
            @yield('content')
        </div>

        {{-- ================= Nav bawah (di bawah lg) ================= --}}
        <nav aria-label="Navigasi kasir" class="lg:hidden fixed bottom-0 inset-x-0 z-30 h-16 bg-white border-t border-outline-variant shadow-nav print:hidden">
            <ul class="h-full grid grid-cols-4 items-center px-1">
                @foreach ($menuKasir as $item)
                    @php
                        $aktif = $activeNav === $item['key'];
                        $belumAda = $item['href'] === null;
                        $badge = $item['key'] === 'pesanan' ? $pesananBaru : 0;
                    @endphp
                    <li>
                        <a
                            href="{{ $item['href'] ?? '#' }}"
                            @if ($aktif) aria-current="page" @endif
                            @if ($belumAda) aria-disabled="true" title="Segera — halaman belum dibuat" @endif
                            class="relative flex flex-col items-center justify-center gap-0.5 py-1 transition-colors duration-state-change ease-state-change
                                {{ $aktif ? 'text-primary' : ($belumAda ? 'text-on-surface-variant/50' : 'text-on-surface-variant hover:text-primary') }}"
                        >
                            <span class="material-symbols-outlined text-[22px]" @if ($aktif) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">{{ $item['icon'] }}</span>
                            @if ($badge > 0)
                                <x-owner.status-badge variant="accent" size="xs" class="absolute top-0 right-1/2 translate-x-5" data-badge-pesanan>{{ $badge }}</x-owner.status-badge>
                            @endif
                            <span class="text-label-sm font-semibold whitespace-nowrap">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('a[aria-disabled="true"]').forEach((a) => a.addEventListener('click', (e) => e.preventDefault()));
            document.querySelectorAll('.form-keluar').forEach((f) => f.addEventListener('submit', function (e) {
                if (f.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: logout dibuat di MODE BACKEND.');
                }
            }));
            // TODO backend (F7): polling jumlah pesanan baru tiap ±15 detik (GET JSON), perbarui [data-badge-pesanan],
            // dan bunyikan notifikasi kalau jumlahnya bertambah. Browser hanya mengizinkan suara setelah ada interaksi pengguna.
        });
    </script>

    @stack('scripts')
</body>
</html>
