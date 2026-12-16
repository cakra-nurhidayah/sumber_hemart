@props([
    'item',
    'selected' => false,
])

@php
    $pembayaran = $item['pembayaran'];
    $penjualan = $item['penjualan'];
    $pelanggan = $item['pengguna'];
    $buktiUrl = $item['bukti_bayar']['file'];
    $metodeKey = strtolower($pembayaran['metode']);
    $metodeLabel = $metodeKey === 'qris' ? 'QRIS' : 'Transfer';
    $badgeVariant = $metodeKey === 'qris' ? 'accent' : 'cream';
    $nominalFormatted = 'Rp ' . number_format($pembayaran['jumlah'], 0, ',', '.');
    $searchText = strtolower($penjualan['no_faktur'] . ' ' . $pelanggan['nama']);

    $desktopStateClasses = $selected
        ? 'lg:bg-cream lg:border-2 lg:border-primary'
        : 'lg:bg-white lg:border lg:border-outline-variant lg:hover:bg-cream';
@endphp

<div
    class="verification-item flex flex-col gap-2"
    data-id="{{ $pembayaran['id'] }}"
    data-metode="{{ $metodeKey }}"
    data-search="{{ $searchText }}"
>
    <article
        role="button"
        tabindex="0"
        data-select-card="{{ $pembayaran['id'] }}"
        aria-pressed="{{ $selected ? 'true' : 'false' }}"
        class="verification-card bg-white text-on-surface border border-outline-variant rounded-md p-4 shadow-card flex items-start justify-between gap-3 transition-colors duration-state-change ease-state-change lg:cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $desktopStateClasses }}"
    >
        <div class="flex flex-col gap-2 min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="font-mono text-mono-sm font-medium text-on-surface-variant tabular-nums">
                    {{ $penjualan['no_faktur'] }}
                </span>
                <x-owner.status-badge :variant="$badgeVariant" size="sm">
                    {{ $metodeLabel }}
                </x-owner.status-badge>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-baseline lg:justify-between gap-0.5 lg:gap-2">
                <h2 class="font-display text-title-md font-semibold text-primary-dark truncate">
                    {{ $pelanggan['nama'] }}
                </h2>
                <p class="font-display text-headline-md font-bold text-primary-dark tabular-nums shrink-0">
                    {{ $nominalFormatted }}
                </p>
            </div>

            <div class="flex items-center gap-1 text-on-surface-variant">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>
                <span class="text-body-sm">{{ $item['waktu_lalu'] }}</span>
            </div>
        </div>

        {{-- Thumbnail bukti hanya untuk mobile (< lg) --}}
        @if (! $buktiUrl)
            <span class="lg:hidden shrink-0 w-20 rounded bg-danger-container text-on-danger-container px-2 py-2 text-center text-label-sm">Bukti tidak ada</span>
        @else
        <button
            type="button"
            class="js-open-lightbox lg:hidden shrink-0 w-16 h-16 rounded overflow-hidden border border-outline-variant bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            data-img-src="{{ $buktiUrl }}"
            data-img-caption="{{ $penjualan['no_faktur'] }} • {{ $pelanggan['nama'] }} ({{ $metodeLabel }} {{ $nominalFormatted }})"
            aria-label="Perbesar bukti pembayaran {{ $penjualan['no_faktur'] }}"
        >
            <img
                src="{{ $buktiUrl }}"
                alt="Bukti pembayaran {{ $metodeLabel }} pesanan {{ $penjualan['no_faktur'] }}"
                class="w-full h-full object-cover"
            >
        </button>
        @endif
    </article>

    {{-- Aksi mobile (< lg) di bawah kartu --}}
    <div class="lg:hidden grid grid-cols-2 gap-2">
        <form method="POST" action="{{ route('owner.verifikasi.setujui') }}">
            @csrf
            <input type="hidden" name="pembayaran_id" value="{{ $pembayaran['id'] }}">
            <button
                type="submit"
                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded bg-primary text-white text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary active:scale-[0.98]"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                <span>Setujui</span>
            </button>
        </form>

        <button
            type="button"
            class="js-open-reject w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded bg-white text-danger border border-danger text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-danger/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger active:scale-[0.98]"
            data-pembayaran-id="{{ $pembayaran['id'] }}"
            data-no-faktur="{{ $penjualan['no_faktur'] }}"
            data-pelanggan="{{ $pelanggan['nama'] }}"
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cancel</span>
            <span>Tolak</span>
        </button>
    </div>
</div>
