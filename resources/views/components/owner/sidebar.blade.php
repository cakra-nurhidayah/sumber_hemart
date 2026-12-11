@props([
    'activeNav' => 'beranda',
    'pendingVerifications' => 0,
    'ownerName' => 'Kak Prasetya',
    'ownerRole' => 'Pemilik Toko',
    'ownerInitials' => 'KP',
    'menu' => [], // grup menu dari owner/partials/menu-owner.php (dikirim layouts.owner)
])

<aside
    aria-label="Navigasi desktop"
    class="hidden lg:flex fixed inset-y-0 left-0 z-30 w-64 min-h-screen bg-primary-dark text-white flex-col justify-between shrink-0 p-4"
>
    <div class="flex flex-col gap-6 min-h-0 overflow-y-auto">
        {{-- Brand --}}
        <div class="flex items-center gap-3 px-2 pt-1">
            <span class="w-10 h-10 rounded-md bg-accent text-on-accent flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
            </span>
            <div class="flex flex-col">
                <span class="font-display text-title-md font-semibold text-white">Sumber Hemart</span>
                <span class="text-body-sm text-primary-container">Subang • Grosir &amp; Minimarket</span>
            </div>
        </div>

        {{-- Sidebar Navigation --}}
        <nav aria-label="Menu utama" class="flex flex-col gap-4">
            @foreach ($menu as $grup)
                <div class="flex flex-col gap-1">
                    @if (!empty($grup['judul']))
                        <p class="px-3 text-label-sm uppercase tracking-wide text-primary-container/70">{{ $grup['judul'] }}</p>
                    @endif
                    <ul class="flex flex-col gap-1">
                        @foreach ($grup['item'] as $item)
                            @php
                                $isActive = $activeNav === $item['key'];
                                $belumAda = $item['href'] === null;
                                $badge = $item['key'] === 'verifikasi' ? $pendingVerifications : 0;
                            @endphp
                            <li>
                                <a
                                    href="{{ $item['href'] ?? '#' }}"
                                    @if ($isActive) aria-current="page" @endif
                                    @if ($belumAda) aria-disabled="true" title="Halaman belum dibuat" @endif
                                    class="flex items-center justify-between gap-3 px-3 py-2 rounded transition-colors duration-state-change ease-state-change {{ $isActive ? 'bg-primary text-white shadow-active' : 'text-primary-container hover:bg-primary hover:text-white' }}"
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <span
                                            class="material-symbols-outlined text-[20px] shrink-0"
                                            @if ($isActive) style="font-variation-settings: 'FILL' 1;" @endif
                                            aria-hidden="true"
                                        >{{ $item['icon'] }}</span>
                                        <span class="text-label-lg font-semibold truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if ($badge > 0)
                                        <x-owner.status-badge variant="accent" size="sm" class="shrink-0">
                                            {{ $badge }}
                                        </x-owner.status-badge>
                                    @elseif ($belumAda)
                                        <span class="text-label-sm text-primary-container/70 shrink-0">Segera</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </div>

    {{-- Owner Footer --}}
    <div class="border-t border-primary pt-3 px-2 flex items-center gap-3">
        <span class="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center text-label-md font-semibold shrink-0">
            {{ $ownerInitials }}
        </span>
        <div class="flex flex-col min-w-0 flex-1">
            <span class="text-label-md font-semibold text-white truncate">{{ $ownerName }}</span>
            <span class="text-body-sm text-primary-container truncate">{{ $ownerRole }}</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="p-2 rounded-full text-primary-container hover:bg-primary hover:text-white transition-colors duration-state-change" aria-label="Keluar" title="Keluar">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
            </button>
        </form>
    </div>
</aside>
