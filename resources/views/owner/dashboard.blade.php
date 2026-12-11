@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $storeLocation = $storeLocation ?? 'Sumber Hemart • Subang';
    $ownerName = $ownerName ?? 'Kak Prasetya';
    $tanggalHariIni = $tanggalHariIni ?? 'Jumat, 4 Desember 2026';
    $hasUnreadNotifications = $hasUnreadNotifications ?? true;
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (agregasi penjualan, stok produk menipis)
    $summaryCards = $summaryCards ?? [
        [
            'judul' => 'Penjualan Hari Ini',
            'nilai' => 'Rp 3.450.000',
            'ikon' => 'payments',
            'is_peringatan' => false,
            'badge_label' => null,
            'badge_variant' => null,
        ],
        [
            'judul' => 'Transaksi',
            'nilai' => '42',
            'ikon' => 'receipt_long',
            'is_peringatan' => false,
            'badge_label' => null,
            'badge_variant' => null,
        ],
        [
            'judul' => 'Pesanan Online Berjalan',
            'nilai' => '5',
            'ikon' => 'local_shipping',
            'is_peringatan' => false,
            'badge_label' => null,
            'badge_variant' => null,
        ],
        [
            'judul' => 'Stok Menipis',
            'nilai' => '8',
            'ikon' => 'inventory_2',
            'is_peringatan' => true,
            'badge_label' => 'Perlu Cek',
            'badge_variant' => 'accent',
        ],
    ];

    // DUMMY: nanti diganti dari controller (rekap penjualan 7 hari terakhir)
    $totalPenjualan7Hari = $totalPenjualan7Hari ?? 22350000;
    $weeklySales = $weeklySales ?? [
        ['hari' => 'Sab', 'total_juta' => '2,4', 'persentase_tinggi' => 58, 'is_puncak' => false, 'is_hari_ini' => false],
        ['hari' => 'Min', 'total_juta' => '4,1', 'persentase_tinggi' => 100, 'is_puncak' => true, 'is_hari_ini' => false],
        ['hari' => 'Sen', 'total_juta' => '2,6', 'persentase_tinggi' => 63, 'is_puncak' => false, 'is_hari_ini' => false],
        ['hari' => 'Sel', 'total_juta' => '3,1', 'persentase_tinggi' => 75, 'is_puncak' => false, 'is_hari_ini' => false],
        ['hari' => 'Rab', 'total_juta' => '2,9', 'persentase_tinggi' => 70, 'is_puncak' => false, 'is_hari_ini' => false],
        ['hari' => 'Kam', 'total_juta' => '3,8', 'persentase_tinggi' => 92, 'is_puncak' => true, 'is_hari_ini' => false],
        ['hari' => 'Jum', 'total_juta' => '3,45', 'persentase_tinggi' => 84, 'is_puncak' => false, 'is_hari_ini' => true],
    ];

    // DUMMY: nanti diganti dari controller (penjualan_detail.nama_barang + SUM qty)
    $topProducts = $topProducts ?? [
        ['nama_barang' => 'Minyak Goreng 1000 ml', 'total_terjual' => 38],
        ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'total_terjual' => 24],
        ['nama_barang' => 'Gula Pasir 1 kg', 'total_terjual' => 21],
        ['nama_barang' => 'Mi Instan Goreng 85 g', 'total_terjual' => 19],
        ['nama_barang' => 'Kopi Bubuk Kapal Api 165 g', 'total_terjual' => 15],
    ];

    // DUMMY: nanti diganti dari controller (tabel penjualan kanal = 'online' join pengguna.nama)
    $recentOnlineOrders = $recentOnlineOrders ?? [
        [
            'no_faktur' => 'SH-20261204-0018',
            'pelanggan_nama' => 'Bu Siti Aminah',
            'total' => 285000,
            'status' => 'baru',
            'created_at' => '5 menit lalu',
        ],
        [
            'no_faktur' => 'SH-20261204-0017',
            'pelanggan_nama' => 'Pak Dedi Kurniawan',
            'total' => 640000,
            'status' => 'disiapkan',
            'created_at' => '18 menit lalu',
        ],
        [
            'no_faktur' => 'SH-20261204-0016',
            'pelanggan_nama' => 'Warung Mba Rina',
            'total' => 415500,
            'status' => 'diantar',
            'created_at' => '34 menit lalu',
        ],
        [
            'no_faktur' => 'SH-20261204-0015',
            'pelanggan_nama' => 'Bu Yanti',
            'total' => 198000,
            'status' => 'selesai',
            'created_at' => '1 jam lalu',
        ],
        [
            'no_faktur' => 'SH-20261204-0014',
            'pelanggan_nama' => 'Toko Berkah Jaya',
            'total' => 870000,
            'status' => 'selesai',
            'created_at' => '2 jam lalu',
        ],
    ];

    $orderStatusMap = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Bayar', 'variant' => 'mint'],
        'baru' => ['label' => 'Baru', 'variant' => 'accent'],
        'disiapkan' => ['label' => 'Disiapkan', 'variant' => 'cream'],
        'diantar' => ['label' => 'Diantar', 'variant' => 'primary-solid'],
        'siap_diambil' => ['label' => 'Siap Diambil', 'variant' => 'primary-solid'],
        'selesai' => ['label' => 'Selesai', 'variant' => 'primary'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'variant' => 'danger'],
    ];

    // DUMMY: nanti diganti dari controller
    $notifications = $notifications ?? [
        ['judul' => '3 bukti pembayaran menunggu verifikasi', 'created_at' => 'Baru saja'],
        ['judul' => 'Stok Minyak Goreng 1000 ml tersisa 6 pcs', 'created_at' => '18 menit lalu'],
        ['judul' => 'Pesanan online baru dari Bu Siti Aminah', 'created_at' => '5 menit lalu'],
    ];
@endphp

@section('title', 'Beranda Owner — Sumber Hemart')
@section('active_nav', 'beranda')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none relative">
        <div class="flex items-center justify-between gap-3">
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex items-center gap-1 lg:hidden">
                    <span class="material-symbols-outlined text-[18px] text-accent" aria-hidden="true">storefront</span>
                    <span class="text-label-md font-semibold text-primary-container">
                        {{ $storeLocation }}
                    </span>
                </div>
                <h1 class="font-display text-headline-lg font-bold text-white lg:text-primary-dark text-balance">
                    <span class="lg:hidden">Halo, {{ $ownerName }}</span>
                    <span class="hidden lg:inline">Beranda</span>
                </h1>
                <p class="hidden lg:block text-body-md text-on-surface-variant">
                    {{ $tanggalHariIni }} • Halo, {{ $ownerName }}
                </p>
            </div>

            <button
                type="button"
                id="owner-notif-toggle"
                aria-label="Notifikasi ({{ count($notifications) }} baru)"
                aria-expanded="false"
                aria-controls="owner-notif-popover"
                class="relative inline-flex items-center justify-center w-10 h-10 lg:w-11 lg:h-11 rounded-full bg-primary text-white lg:bg-white lg:text-primary-dark lg:shadow-card transition-colors duration-state-change ease-state-change hover:opacity-90 lg:hover:opacity-100 lg:hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent lg:focus-visible:ring-primary shrink-0"
            >
                <span class="material-symbols-outlined text-[20px] lg:text-[22px]" aria-hidden="true">notifications</span>
                @if ($hasUnreadNotifications)
                    <span
                        class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-accent border-2 border-primary-dark lg:-top-1 lg:-right-1 lg:w-auto lg:min-w-5 lg:h-5 lg:px-1 lg:border-0 lg:text-on-accent lg:text-label-sm lg:font-semibold lg:flex lg:items-center lg:justify-center tabular-nums"
                        aria-hidden="true"
                    >
                        <span class="hidden lg:inline">{{ count($notifications) }}</span>
                    </span>
                @endif
            </button>
        </div>

        {{-- Notification Popover --}}
        <div
            id="owner-notif-popover"
            class="hidden absolute right-4 top-20 lg:right-0 lg:top-14 z-30 w-72 bg-white text-on-surface rounded-md border border-outline-variant shadow-header overflow-hidden"
            role="region"
            aria-label="Daftar notifikasi"
        >
            <div class="px-4 py-2.5 bg-cream border-b border-outline-variant flex items-center justify-between">
                <span class="text-label-md text-primary-dark">Notifikasi Terbaru</span>
                <x-owner.status-badge variant="accent" size="sm">{{ count($notifications) }}</x-owner.status-badge>
            </div>
            <ul class="divide-y divide-outline-variant">
                @foreach ($notifications as $notif)
                    <li class="px-4 py-2.5 flex flex-col gap-0.5">
                        <span class="text-body-md font-medium text-on-surface">{{ $notif['judul'] }}</span>
                        <span class="text-label-sm text-on-surface-variant">{{ $notif['created_at'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </header>
@endsection

@section('content')
    {{-- Summary Grid (2x2 on mobile, 4 columns on desktop) --}}
    <section aria-label="Ringkasan hari ini">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
            @foreach ($summaryCards as $card)
                <x-owner.summary-card
                    :title="$card['judul']"
                    :value="$card['nilai']"
                    :icon="$card['ikon']"
                    :icon-color="$card['is_peringatan'] ? 'text-accent' : 'text-primary'"
                >
                    @if (!empty($card['badge_label']))
                        <x-owner.status-badge :variant="$card['badge_variant']" size="sm">
                            {{ $card['badge_label'] }}
                        </x-owner.status-badge>
                    @endif
                </x-owner.summary-card>
            @endforeach
        </div>
    </section>

    {{-- Yellow-highlighted Payment Verification Alert Card --}}
    @if ($pendingVerificationCount > 0)
        <section aria-label="Peringatan verifikasi pembayaran">
            <div
                role="alert"
                class="w-full bg-cream border border-accent rounded-md p-3 shadow-card flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-accent text-on-accent flex items-center justify-center shrink-0" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">fact_check</span>
                    </span>
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <span class="text-label-lg font-semibold text-primary-dark text-pretty">
                            {{ $pendingVerificationCount }} bukti pembayaran menunggu verifikasi
                        </span>
                    </div>
                </div>
                <a
                    href="{{ route('owner.verifikasi') }}"
                    class="shrink-0 px-4 py-2 rounded bg-primary text-white text-label-md font-semibold transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary active:scale-[0.98]"
                >
                    <span class="lg:hidden">Periksa</span>
                    <span class="hidden lg:inline">Periksa Sekarang</span>
                </a>
            </div>
        </section>
    @endif

    {{-- Two-Column Area on Desktop: Left (Wider) 7-Day Chart + Right Top 5 Products --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-4 items-stretch">
        {{-- 7-Day Sales Bar Chart --}}
        <section aria-label="Grafik penjualan 7 hari terakhir" class="lg:col-span-7 flex">
            <article class="w-full bg-white text-on-surface rounded-md p-4 shadow-card flex flex-col justify-between gap-3 lg:gap-6">
                <header class="flex items-center justify-between gap-2">
                    <div class="flex flex-col gap-0.5">
                        <h2 class="font-display text-title-md font-semibold text-primary-dark">
                            Penjualan 7 Hari Terakhir
                        </h2>
                        <span class="hidden lg:block text-body-sm text-on-surface-variant tabular-nums">
                            Total Rp {{ number_format($totalPenjualan7Hari, 0, ',', '.') }} dalam 7 hari terakhir
                        </span>
                    </div>
                    <x-owner.status-badge variant="cream" size="sm" class="shrink-0">
                        Juta Rp
                    </x-owner.status-badge>
                </header>

                <div class="grid grid-cols-7 gap-2 lg:gap-3 items-end pt-2" role="img" aria-label="Grafik batang penjualan harian selama 7 hari terakhir">
                    @foreach ($weeklySales as $day)
                        @php
                            $barColorClass = $day['is_hari_ini']
                                ? 'bg-accent'
                                : ($day['is_puncak'] ? 'bg-primary' : 'bg-primary-container');
                        @endphp
                        <div class="flex flex-col items-center gap-1">
                            <span class="text-label-sm font-semibold tabular-nums {{ $day['is_hari_ini'] ? 'text-primary-dark' : 'text-on-surface-variant' }}">
                                {{ $day['total_juta'] }}
                            </span>
                            <div class="w-full h-24 lg:h-44 flex items-end justify-center">
                                <div
                                    class="w-full max-w-6 lg:max-w-10 rounded-t-sm {{ $barColorClass }}"
                                    style="height: {{ $day['persentase_tinggi'] }}%;"
                                ></div>
                            </div>
                            <span class="{{ $day['is_hari_ini'] ? 'text-label-sm font-semibold text-primary-dark' : 'text-label-md font-normal text-on-surface-variant' }}">
                                {{ $day['hari'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        {{-- Top 5 Best-Selling Products Today --}}
        <section aria-label="Produk Terlaris Hari Ini" class="lg:col-span-5 flex">
            <article class="w-full bg-white text-on-surface rounded-md p-4 shadow-card flex flex-col gap-3">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-title-md font-semibold text-primary-dark">
                        Produk Terlaris Hari Ini
                    </h2>
                    <a href="{{ route('owner.laporan', ['tab' => 'terlaris', 'rentang' => 'hari']) }}" class="text-label-md font-semibold text-primary hover:text-primary-dark shrink-0">
                        Lihat Semua
                    </a>
                </header>

                <ul class="divide-y divide-outline-variant">
                    @foreach ($topProducts as $product)
                        @php
                            $rank = $loop->iteration;
                            $isTopOne = $rank === 1;
                        @endphp
                        <li class="flex items-center justify-between gap-3 {{ $isTopOne ? 'py-3 lg:py-2 px-2 -mx-2 rounded bg-cream' : ($loop->last ? 'pt-3 pb-1 lg:pt-2' : 'py-3 lg:py-2') }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-full text-label-md font-semibold flex items-center justify-center shrink-0 tabular-nums {{ $isTopOne ? 'bg-accent text-on-accent' : 'bg-mint text-primary-dark' }}">
                                    {{ $rank }}
                                </span>
                                <span class="{{ $isTopOne ? 'text-label-lg font-semibold text-primary-dark' : 'text-label-lg font-normal text-on-surface' }}">
                                    {{ $product['nama_barang'] }}
                                </span>
                            </div>
                            <span class="text-label-md font-semibold tabular-nums shrink-0 {{ $isTopOne ? 'text-primary-dark' : 'text-primary' }}">
                                {{ $product['total_terjual'] }} terjual
                            </span>
                        </li>
                    @endforeach
                </ul>
            </article>
        </section>
    </div>

    {{-- Bottom (Desktop only): Pesanan Online Terbaru Table --}}
    <section aria-label="Pesanan Online Terbaru" class="hidden lg:flex bg-white rounded-md shadow-card flex-col overflow-hidden">
        <header class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-3">
            <h2 class="font-display text-title-md font-semibold text-primary-dark">
                Pesanan Online Terbaru
            </h2>
            <span class="text-body-sm text-on-surface-variant">
                {{ count($recentOnlineOrders) }} pesanan terbaru hari ini
            </span>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-cream">
                        <th scope="col" class="px-4 py-2 text-label-md font-semibold text-primary-dark">No. Faktur</th>
                        <th scope="col" class="px-3 py-2 text-label-md font-semibold text-primary-dark">Pelanggan</th>
                        <th scope="col" class="px-3 py-2 text-label-md font-semibold text-primary-dark text-right">Total</th>
                        <th scope="col" class="px-3 py-2 text-label-md font-semibold text-primary-dark">Status</th>
                        <th scope="col" class="px-4 py-2 text-label-md font-semibold text-primary-dark text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @foreach ($recentOnlineOrders as $order)
                        @php
                            $statusInfo = $orderStatusMap[$order['status']] ?? ['label' => ucfirst($order['status']), 'variant' => 'mint'];
                        @endphp
                        <tr class="hover:bg-mint/60 transition-colors duration-state-change">
                            <td class="px-4 py-3 font-mono text-mono-sm font-medium text-on-surface-variant tabular-nums whitespace-nowrap">
                                {{ $order['no_faktur'] }}
                            </td>
                            <td class="px-3 py-3 text-body-md text-on-surface whitespace-nowrap">
                                {{ $order['pelanggan_nama'] }}
                            </td>
                            <td class="px-3 py-3 text-right text-label-lg font-semibold text-primary-dark tabular-nums whitespace-nowrap">
                                Rp {{ number_format($order['total'], 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <x-owner.status-badge :variant="$statusInfo['variant']" size="sm">
                                    {{ $statusInfo['label'] }}
                                </x-owner.status-badge>
                            </td>
                            <td class="px-4 py-3 text-right text-body-sm text-on-surface-variant whitespace-nowrap">
                                {{ $order['created_at'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const notifToggle = document.getElementById('owner-notif-toggle');
            const notifPopover = document.getElementById('owner-notif-popover');

            if (notifToggle && notifPopover) {
                notifToggle.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const isHidden = notifPopover.classList.contains('hidden');
                    notifPopover.classList.toggle('hidden', !isHidden);
                    notifToggle.setAttribute('aria-expanded', String(isHidden));
                });

                document.addEventListener('click', function (event) {
                    if (!notifPopover.classList.contains('hidden') && !notifPopover.contains(event.target)) {
                        notifPopover.classList.add('hidden');
                        notifToggle.setAttribute('aria-expanded', 'false');
                    }
                });
            }
        });
    </script>
@endpush
