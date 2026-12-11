<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Beranda Owner — Sumber Hemart')</title>

    @include('layouts.partials.aset-head')

    @stack('styles')
</head>
<body class="bg-mint text-on-surface font-body antialiased">
    @php
        $activeNav = trim($__env->yieldContent('active_nav', 'beranda'));
        $pendingVerifications = (int) trim($__env->yieldContent('pending_verifications', '0'));

        // Satu sumber daftar menu (grup Utama / Barang / Lainnya). Nanti diisi lewat View Composer.
        $menuOwner = include resource_path('views/owner/partials/menu-owner.php');

        // HP & tablet: 4 menu di nav bawah, sisanya di sheet "Lainnya" (tetap dikelompokkan)
        $kunciBawah = ['beranda', 'verifikasi', 'produk', 'laporan'];
        $navItems = array_values(array_filter(
            array_merge(...array_column($menuOwner, 'item')),
            fn ($i) => in_array($i['key'], $kunciBawah, true)
        ));
        $moreGroups = [];
        foreach ($menuOwner as $grup) {
            $sisa = array_values(array_filter($grup['item'], fn ($i) => !in_array($i['key'], $kunciBawah, true)));
            if ($sisa) {
                $moreGroups[] = ['judul' => $grup['judul'], 'item' => $sisa];
            }
        }

        $isMoreActive = in_array($activeNav, array_column(array_merge(...array_column($moreGroups, 'item')), 'key'), true);

        $penggunaLogin = auth()->user();
        $namaPengguna = $penggunaLogin?->nama ?? 'Owner';
        $inisialPengguna = collect(preg_split('/\s+/', trim($namaPengguna)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    @endphp

    <div class="min-h-screen flex bg-mint relative lg:pl-64">
        <x-owner.sidebar
            :active-nav="$activeNav"
            :pending-verifications="$pendingVerifications"
            :menu="$menuOwner"
            :owner-name="$namaPengguna"
            owner-role="Pemilik Toko"
            :owner-initials="$inisialPengguna"
        />

        <div class="flex-1 min-w-0 w-full max-w-2xl mx-auto lg:max-w-none lg:mx-0 lg:p-6 flex flex-col lg:gap-4">
            @yield('header')

            <main class="flex-1 px-4 py-4 pb-24 lg:p-0 flex flex-col gap-5 lg:gap-4">
                @include('owner.partials.pesan')
                @yield('content')
            </main>
        </div>

        {{-- Quick Menu Sheet for "Lainnya" (Mobile/Tablet only) --}}
        <div
            id="owner-more-sheet"
            class="hidden lg:hidden fixed inset-x-0 bottom-16 z-30 max-w-2xl mx-auto px-4 pb-2"
            role="dialog"
            aria-label="Menu lainnya"
        >
            <div class="bg-white rounded-md border border-outline-variant shadow-header overflow-y-auto max-h-[70vh]">
                @foreach ($moreGroups as $grup)
                    @if (!empty($grup['judul']))
                        <p class="px-4 pt-3 pb-1 text-label-sm uppercase tracking-wide text-on-surface-variant {{ $loop->first ? '' : 'border-t border-outline-variant' }}">{{ $grup['judul'] }}</p>
                    @endif
                    <div class="divide-y divide-outline-variant">
                        @foreach ($grup['item'] as $moreItem)
                            @php
                                $isItemActive = $activeNav === $moreItem['key'];
                                $belumAda = $moreItem['href'] === null;
                            @endphp
                            <a
                                href="{{ $moreItem['href'] ?? '#' }}"
                                @if ($isItemActive) aria-current="page" @endif
                                @if ($belumAda) aria-disabled="true" @endif
                                class="flex items-center justify-between px-4 py-3 text-body-md transition-colors duration-state-change {{ $isItemActive ? 'bg-cream text-primary-dark font-semibold' : 'text-on-surface hover:bg-mint' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">{{ $moreItem['icon'] }}</span>
                                    <span class="font-medium">{{ $moreItem['label'] }}</span>
                                </span>
                                @if ($belumAda)
                                    <x-owner.status-badge variant="cream">Segera</x-owner.status-badge>
                                @else
                                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">chevron_right</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
                <form method="POST" action="{{ route('logout') }}" class="border-t border-outline-variant">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 text-body-md text-danger hover:bg-mint transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
                        <span class="font-medium">Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Bottom Navigation Bar (Mobile/Tablet only) --}}
        <nav aria-label="Navigasi utama" class="lg:hidden fixed bottom-0 inset-x-0 z-20 max-w-2xl mx-auto bg-white border-t border-outline-variant shadow-nav">
            <ul class="grid grid-cols-5 items-center py-2 px-1">
                @foreach ($navItems as $item)
                    @php
                        $isActive = $activeNav === $item['key'];
                        $badge = $item['key'] === 'verifikasi' ? $pendingVerifications : 0;
                    @endphp
                    <li>
                        <a
                            href="{{ $item['href'] ?? '#' }}"
                            @if ($isActive) aria-current="page" @endif
                            class="relative flex flex-col items-center justify-center gap-0.5 py-1 transition-colors duration-state-change ease-state-change {{ $isActive ? 'text-primary' : 'text-on-surface-variant hover:text-primary' }}"
                        >
                            <span
                                class="material-symbols-outlined text-[22px]"
                                @if ($isActive) style="font-variation-settings: 'FILL' 1;" @endif
                                aria-hidden="true"
                            >{{ $item['icon'] }}</span>

                            @if ($badge > 0)
                                <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-3">
                                    {{ $badge }}
                                </x-owner.status-badge>
                            @endif

                            <span class="text-label-sm font-semibold">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach

                <li>
                    <button
                        type="button"
                        id="owner-more-toggle"
                        aria-expanded="false"
                        aria-controls="owner-more-sheet"
                        class="w-full flex flex-col items-center justify-center gap-0.5 py-1 transition-colors duration-state-change ease-state-change {{ $isMoreActive ? 'text-primary' : 'text-on-surface-variant hover:text-primary' }}"
                    >
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">more_horiz</span>
                        <span class="text-label-sm font-semibold">Lainnya</span>
                    </button>
                </li>
            </ul>
        </nav>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const moreToggle = document.getElementById('owner-more-toggle');
            const moreSheet = document.getElementById('owner-more-sheet');

            if (moreToggle && moreSheet) {
                moreToggle.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const isHidden = moreSheet.classList.contains('hidden');
                    moreSheet.classList.toggle('hidden', !isHidden);
                    moreToggle.setAttribute('aria-expanded', String(isHidden));
                    moreToggle.classList.toggle('text-primary', isHidden);
                    moreToggle.classList.toggle('text-on-surface-variant', !isHidden);
                });

                document.addEventListener('click', function (event) {
                    if (!moreSheet.classList.contains('hidden') && !moreSheet.contains(event.target)) {
                        moreSheet.classList.add('hidden');
                        moreToggle.setAttribute('aria-expanded', 'false');
                        moreToggle.classList.remove('text-primary');
                        moreToggle.classList.add('text-on-surface-variant');
                    }
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
