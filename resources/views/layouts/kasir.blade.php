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
    Layout kasir. Tablet/komputer landscape (lg+): rail ikon hijau di kiri. HP & tablet portrait: nav bawah 5 kolom
    (4 menu + Keluar untuk kasir, atau + Owner untuk owner; owner keluar dari halaman owner).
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
                                @if ($item['key'] === 'pesanan')
                                    <x-owner.status-badge variant="accent" size="xs" class="absolute top-1 right-2" :hidden="$badge === 0" data-badge-pesanan>{{ $badge }}</x-owner.status-badge>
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
                <span class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center text-label-md" title="{{ $namaKasir }}">{{ $inisialKasir }}</span>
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
            <ul class="h-full grid grid-cols-5 items-center px-1">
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
                            @if ($item['key'] === 'pesanan')
                                <x-owner.status-badge variant="accent" size="xs" class="absolute top-0 right-1/2 translate-x-5" :hidden="$badge === 0" data-badge-pesanan>{{ $badge }}</x-owner.status-badge>
                            @endif
                            {{-- 5 kolom: "Minyak & Poin" dipendekkan di HP supaya tidak berdempetan --}}
                            <span class="text-label-sm font-semibold whitespace-nowrap">@if ($item['key'] === 'minyak-poin')Minyak<span class="max-sm:sr-only"> & Poin</span>@else{{ $item['label'] }}@endif</span>
                        </a>
                    </li>
                @endforeach
                @if (count($menuKasir) === 4)
                    <li>
                        <form method="POST" action="{{ route('logout') }}" class="form-keluar">
                            @csrf
                            <button type="submit" class="w-full flex flex-col items-center justify-center gap-0.5 py-1 text-on-surface-variant hover:text-danger transition-colors duration-state-change ease-state-change">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">logout</span>
                                <span class="text-label-sm font-semibold whitespace-nowrap">Keluar</span>
                            </button>
                        </form>
                    </li>
                @endif
            </ul>
        </nav>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('a[aria-disabled="true"]').forEach((a) => a.addEventListener('click', (e) => e.preventDefault()));
            // Tombol Keluar bersebelahan dengan Riwayat di HP: tanya dulu supaya tidak keluar karena salah ketuk
            document.querySelectorAll('.form-keluar').forEach((f) => f.addEventListener('submit', (e) => { if (!confirm('Keluar dari akun kasir?')) e.preventDefault(); }));

            // F7: polling pesanan baru + pembayaran QRIS yang perlu dicek, tiap 15 detik di semua halaman kasir. Kalau bertambah: badge diperbarui,
            // judul tab diberi tanda, dan bunyi "ding" (WebAudio, tanpa file). Browser baru mengizinkan suara setelah ada klik.
            let terakhir = {{ (int) $pesananBaru }};
            let suara = null;
            document.addEventListener('click', () => { suara = suara || new (window.AudioContext || window.webkitAudioContext)(); }, { once: true });
            const ding = () => {
                if (!suara) return;
                const o = suara.createOscillator(), g = suara.createGain();
                o.frequency.value = 880; o.connect(g); g.connect(suara.destination);
                g.gain.setValueAtTime(0.25, suara.currentTime); g.gain.exponentialRampToValueAtTime(0.001, suara.currentTime + 0.6);
                o.start(); o.stop(suara.currentTime + 0.6);
            };
            const judulAsli = document.title;
            setInterval(() => {
                if (document.hidden && !suara) return;
                fetch(@json(route('kasir.pesanan.ringkas')), { headers: { Accept: 'application/json' } })
                    .then((r) => r.ok ? r.json() : null)
                    .then((d) => {
                        if (!d) return;
                        const jumlah = d.baru + d.cek;
                        document.querySelectorAll('[data-badge-pesanan]').forEach((b) => { b.textContent = jumlah; b.hidden = jumlah === 0; });
                        if (jumlah > terakhir) {
                            ding();
                            document.title = '(' + jumlah + ') ' + judulAsli;
                            document.dispatchEvent(new CustomEvent('pesanan-baru', { detail: d }));
                        } else if (jumlah === 0) {
                            document.title = judulAsli;
                        }
                        terakhir = jumlah;
                    })
                    .catch(() => {});
            }, 15000);
        });
    </script>

    @stack('scripts')
</body>
</html>
