@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller (query pembayaran berstatus 'menunggu_verifikasi' dengan metode qris/transfer, join bukti_bayar, penjualan, penjualan_detail, pengguna)
    $storeLocation = $storeLocation ?? 'Sumber Hemart • Subang';
    $hasUnreadNotifications = $hasUnreadNotifications ?? true;
    $notifications = $notifications ?? [
        ['judul' => '5 bukti pembayaran menunggu verifikasi', 'created_at' => 'Baru saja'],
        ['judul' => 'Pembayaran QRIS baru dari Bu Siti Aminah', 'created_at' => '12 menit lalu'],
        ['judul' => 'Bukti transfer diunggah oleh Pak Dedi Kurniawan', 'created_at' => '27 menit lalu'],
    ];

    // DUMMY: nanti diganti dari controller
    $pembayaranAntrean = $pembayaranAntrean ?? [
        [
            'pembayaran' => [
                'id' => 101,
                'penjualan_id' => 201,
                'metode' => 'qris',
                'jumlah' => 285000,
                'status' => 'menunggu_verifikasi',
                'dibayar_pada' => '2026-12-04 17:09:00',
                'alasan_tolak' => null,
            ],
            'bukti_bayar' => [
                // DUMMY: nanti pakai Storage::url($pembayaran->buktiBayar->file)
                'file' => 'images/dummy/bukti-qris-1.svg',
            ],
            'penjualan' => [
                'no_faktur' => 'SH-20261202-0002',
                'pengambilan' => 'antar',
                'nama_penerima' => 'Bu Siti Aminah',
                'no_hp_penerima' => '0812-9988-7766',
                'alamat_antar' => 'Jl. Kartini No. 14, Kel. Karanganyar, Kec. Subang, Kab. Subang',
                'subtotal' => 275500,
                'ongkir' => 9500,
                'potongan_poin' => 0,
                'total' => 285000,
            ],
            'penjualan_detail' => [
                [
                    'nama_barang' => 'Beras Pandan Wangi 5 kg',
                    'nama_satuan' => 'karung',
                    'jumlah' => 2,
                    'harga' => 74000,
                    'subtotal' => 148000,
                ],
                [
                    'nama_barang' => 'Minyak Goreng 1000 ml',
                    'nama_satuan' => 'botol',
                    'jumlah' => 5,
                    'harga' => 18500,
                    'subtotal' => 92500,
                ],
                [
                    'nama_barang' => 'Gula Pasir 1 kg',
                    'nama_satuan' => 'bungkus',
                    'jumlah' => 2,
                    'harga' => 17500,
                    'subtotal' => 35000,
                ],
            ],
            'pengguna' => [
                'nama' => 'Bu Siti Aminah',
                'no_hp' => '0812-9988-7766',
            ],
            // DUMMY: nanti dihitung dari pembayaran.dibayar_pada / created_at
            'waktu_lalu' => '12 menit lalu',
        ],
        [
            'pembayaran' => [
                'id' => 102,
                'penjualan_id' => 202,
                'metode' => 'transfer',
                'jumlah' => 640000,
                'status' => 'menunggu_verifikasi',
                'dibayar_pada' => '2026-12-04 16:54:00',
                'alasan_tolak' => null,
            ],
            'bukti_bayar' => [
                'file' => 'images/dummy/bukti-transfer-1.svg',
            ],
            'penjualan' => [
                'no_faktur' => 'SH-20261204-0019',
                'pengambilan' => 'antar',
                'nama_penerima' => 'Pak Dedi Kurniawan',
                'no_hp_penerima' => '0813-4455-6677',
                'alamat_antar' => 'Perum Subang Asri Blok C-8, Kec. Cibogo, Kab. Subang',
                'subtotal' => 628000,
                'ongkir' => 12000,
                'potongan_poin' => 0,
                'total' => 640000,
            ],
            'penjualan_detail' => [
                [
                    'nama_barang' => 'Beras Pandan Wangi 5 kg',
                    'nama_satuan' => 'karung',
                    'jumlah' => 6,
                    'harga' => 74000,
                    'subtotal' => 444000,
                ],
                [
                    'nama_barang' => 'Minyak Goreng 1000 ml',
                    'nama_satuan' => 'botol',
                    'jumlah' => 10,
                    'harga' => 18400,
                    'subtotal' => 184000,
                ],
            ],
            'pengguna' => [
                'nama' => 'Pak Dedi Kurniawan',
                'no_hp' => '0813-4455-6677',
            ],
            // DUMMY: nanti dihitung dari pembayaran.dibayar_pada / created_at
            'waktu_lalu' => '27 menit lalu',
        ],
        [
            'pembayaran' => [
                'id' => 103,
                'penjualan_id' => 203,
                'metode' => 'qris',
                'jumlah' => 152500,
                'status' => 'menunggu_verifikasi',
                'dibayar_pada' => '2026-12-04 16:40:00',
                'alasan_tolak' => null,
            ],
            'bukti_bayar' => [
                'file' => 'images/dummy/bukti-qris-2.svg',
            ],
            'penjualan' => [
                'no_faktur' => 'SH-20261204-0020',
                'pengambilan' => 'ambil',
                'nama_penerima' => null,
                'no_hp_penerima' => null,
                'alamat_antar' => null,
                'subtotal' => 152500,
                'ongkir' => 0,
                'potongan_poin' => 0,
                'total' => 152500,
            ],
            'penjualan_detail' => [
                [
                    'nama_barang' => 'Mi Instan Goreng 85 g',
                    'nama_satuan' => 'dus',
                    'jumlah' => 1,
                    'harga' => 116500,
                    'subtotal' => 116500,
                ],
                [
                    'nama_barang' => 'Kopi Bubuk Kapal Api 165 g',
                    'nama_satuan' => 'bungkus',
                    'jumlah' => 2,
                    'harga' => 18000,
                    'subtotal' => 36000,
                ],
            ],
            'pengguna' => [
                'nama' => 'Warung Mba Rina',
                'no_hp' => '0852-7788-9900',
            ],
            // DUMMY: nanti dihitung dari pembayaran.dibayar_pada / created_at
            'waktu_lalu' => '41 menit lalu',
        ],
        [
            'pembayaran' => [
                'id' => 104,
                'penjualan_id' => 204,
                'metode' => 'transfer',
                'jumlah' => 870000,
                'status' => 'menunggu_verifikasi',
                'dibayar_pada' => '2026-12-04 16:15:00',
                'alasan_tolak' => null,
            ],
            'bukti_bayar' => [
                'file' => 'images/dummy/bukti-transfer-2.svg',
            ],
            'penjualan' => [
                'no_faktur' => 'SH-20261204-0021',
                'pengambilan' => 'antar',
                'nama_penerima' => 'Toko Berkah Jaya',
                'no_hp_penerima' => '0815-2233-4455',
                'alamat_antar' => 'Jl. Otto Iskandardinata No. 88, Kec. Subang, Kab. Subang',
                'subtotal' => 855000,
                'ongkir' => 15000,
                'potongan_poin' => 0,
                'total' => 870000,
            ],
            'penjualan_detail' => [
                [
                    'nama_barang' => 'Minyak Goreng Tropical Botol 1000 ml',
                    'nama_satuan' => 'dus',
                    'jumlah' => 2,
                    'harga' => 216000,
                    'subtotal' => 432000,
                ],
                [
                    'nama_barang' => 'Detergen Bubuk Rinso Anti Noda 770 g',
                    'nama_satuan' => 'bungkus',
                    'jumlah' => 6,
                    'harga' => 24500,
                    'subtotal' => 147000,
                ],
                [
                    'nama_barang' => 'Kecap Manis Bango Refill 520 ml',
                    'nama_satuan' => 'pouch',
                    'jumlah' => 5,
                    'harga' => 23000,
                    'subtotal' => 115000,
                ],
                [
                    'nama_barang' => 'Tepung Terigu Segitiga Biru 1 kg',
                    'nama_satuan' => 'bungkus',
                    'jumlah' => 6,
                    'harga' => 13500,
                    'subtotal' => 81000,
                ],
                [
                    'nama_barang' => 'Susu Kental Manis Frisian Flag 545 g',
                    'nama_satuan' => 'kaleng',
                    'jumlah' => 3,
                    'harga' => 16000,
                    'subtotal' => 48000,
                ],
                [
                    'nama_barang' => 'Kopi Bubuk Kapal Api Special 165 g',
                    'nama_satuan' => 'bungkus',
                    'jumlah' => 2,
                    'harga' => 16000,
                    'subtotal' => 32000,
                ],
            ],
            'pengguna' => [
                'nama' => 'Toko Berkah Jaya',
                'no_hp' => '0815-2233-4455',
            ],
            // DUMMY: nanti dihitung dari pembayaran.dibayar_pada / created_at
            'waktu_lalu' => '1 jam lalu',
        ],
        [
            'pembayaran' => [
                'id' => 105,
                'penjualan_id' => 205,
                'metode' => 'qris',
                'jumlah' => 148000,
                'status' => 'menunggu_verifikasi',
                'dibayar_pada' => '2026-12-04 15:50:00',
                'alasan_tolak' => null,
            ],
            'bukti_bayar' => [
                'file' => 'images/dummy/bukti-qris-3.svg',
            ],
            'penjualan' => [
                'no_faktur' => 'SH-20261204-0022',
                'pengambilan' => 'antar',
                'nama_penerima' => 'Bu Yanti',
                'no_hp_penerima' => '0819-6677-8899',
                'alamat_antar' => 'Jl. Sutaatmaja No. 27, Kel. Pasirkareumbi, Kec. Subang',
                'subtotal' => 190000,
                'ongkir' => 8000,
                'potongan_poin' => 0,
                'total' => 198000,
            ],
            'penjualan_detail' => [
                [
                    'nama_barang' => 'Minyak Goreng 1000 ml',
                    'nama_satuan' => 'botol',
                    'jumlah' => 4,
                    'harga' => 18500,
                    'subtotal' => 74000,
                ],
                [
                    'nama_barang' => 'Beras Pandan Wangi 5 kg',
                    'nama_satuan' => 'karung',
                    'jumlah' => 1,
                    'harga' => 74000,
                    'subtotal' => 74000,
                ],
                [
                    'nama_barang' => 'Teh Celup Sosro Kotak 50 g',
                    'nama_satuan' => 'kotak',
                    'jumlah' => 6,
                    'harga' => 7000,
                    'subtotal' => 42000,
                ],
            ],
            'pengguna' => [
                'nama' => 'Bu Yanti',
                'no_hp' => '0819-6677-8899',
            ],
            // DUMMY: nanti dihitung dari pembayaran.dibayar_pada / created_at
            'waktu_lalu' => '1 jam 30 menit lalu',
        ],
    ];

    $pendingVerificationsCount = count($pembayaranAntrean);
@endphp

@section('title', 'Verifikasi Pembayaran — Sumber Hemart')
@section('active_nav', 'verifikasi')
@section('pending_verifications', $pendingVerificationsCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none relative">
        <div class="flex items-center justify-between gap-3">
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex items-center gap-1 lg:hidden">
                    <span class="material-symbols-outlined text-[18px] text-accent" aria-hidden="true">storefront</span>
                    <span class="text-label-md font-semibold text-mint">
                        {{ $storeLocation }}
                    </span>
                </div>
                <h1 class="font-display text-headline-lg font-bold text-white lg:text-primary-dark text-balance">
                    Verifikasi Pembayaran
                </h1>
            </div>

            <button
                type="button"
                id="owner-notif-toggle"
                aria-label="Notifikasi ({{ count($notifications) }} baru)"
                aria-expanded="false"
                aria-controls="owner-notif-popover"
                class="lg:hidden relative inline-flex items-center justify-center w-10 h-10 rounded-full bg-primary text-white transition-colors duration-state-change ease-state-change hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent shrink-0"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
                @if ($hasUnreadNotifications)
                    <span
                        class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-accent border-2 border-primary-dark"
                        aria-hidden="true"
                    ></span>
                @endif
            </button>
        </div>

        {{-- Popover Notifikasi (Mobile) --}}
        <div
            id="owner-notif-popover"
            class="hidden lg:hidden absolute right-4 top-20 z-30 w-72 bg-white text-on-surface rounded-md border border-outline-variant shadow-header overflow-hidden"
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
    {{-- Baris Filter Chip (Mobile + Desktop) & Search (Desktop saja) --}}
    <section aria-label="Filter dan pencarian pembayaran" class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2" role="tablist" aria-label="Metode pembayaran">
            <button
                type="button"
                role="tab"
                aria-selected="true"
                data-filter="semua"
                class="js-filter-chip px-4 py-2 rounded-full bg-primary text-white border border-transparent text-label-md font-semibold transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            >
                Semua
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="false"
                data-filter="qris"
                class="js-filter-chip px-4 py-2 rounded-full bg-white text-on-surface border border-outline-variant text-label-md font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            >
                QRIS
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="false"
                data-filter="transfer"
                class="js-filter-chip px-4 py-2 rounded-full bg-white text-on-surface border border-outline-variant text-label-md font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            >
                Transfer
            </button>
        </div>

        {{-- Pencarian hanya dari lg --}}
        <div class="hidden lg:block relative w-80 max-w-full">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input
                id="queue-search"
                type="search"
                placeholder="Cari no. faktur atau nama pelanggan..."
                aria-label="Cari nomor faktur atau nama pelanggan"
                class="w-full pl-10 pr-3 py-2 rounded border border-outline bg-white text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
        </div>
    </section>

    @if (count($pembayaranAntrean) === 0)
        <section aria-label="Antrean kosong" class="bg-white rounded-md border border-outline-variant p-8 text-center shadow-card flex flex-col items-center justify-center gap-2">
            <span class="w-12 h-12 rounded-full bg-mint text-primary flex items-center justify-center" aria-hidden="true">
                <span class="material-symbols-outlined text-[26px]">verified</span>
            </span>
            <h2 class="font-display text-title-md font-semibold text-primary-dark">
                Tidak ada bukti pembayaran yang menunggu verifikasi
            </h2>
            <p class="text-body-md text-on-surface-variant">
                Semua pembayaran QRIS dan transfer yang masuk sudah diperiksa.
            </p>
        </section>
    @else
        {{-- Layout 2 Kolom di Desktop (~40% kiri / ~60% kanan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Kolom Kiri: Antrean Kartu (Mobile penuh, Desktop ~40% = 5 dari 12 kolom dengan scroll mandiri) --}}
            <section
                aria-label="Antrean bukti pembayaran menunggu verifikasi"
                class="lg:col-span-5 flex flex-col gap-4 lg:gap-3 lg:h-[calc(100vh-11.5rem)] lg:overflow-y-auto lg:pr-1"
            >
                @forelse ($pembayaranAntrean as $item)
                    <x-owner.verification-card :item="$item" :selected="$loop->first" />
                @empty
                    <div class="bg-white rounded-md border border-outline-variant p-6 text-center text-body-md text-on-surface-variant">
                        Tidak ada bukti pembayaran yang menunggu verifikasi
                    </div>
                @endforelse

                {{-- Empty state hasil filter / pencarian --}}
                <div
                    id="queue-filter-empty"
                    class="hidden bg-white rounded-md border border-outline-variant p-6 text-center shadow-card"
                >
                    <div class="flex flex-col items-center gap-2">
                        <span class="material-symbols-outlined text-[28px] text-on-surface-variant" aria-hidden="true">filter_alt_off</span>
                        <p class="text-body-md font-medium text-primary-dark">
                            Tidak ada bukti pembayaran untuk filter ini
                        </p>
                    </div>
                </div>
            </section>

            {{-- Kolom Kanan: Panel Detail (Hanya dari lg, hidden lg:block) --}}
            <section aria-label="Detail pesanan terpilih" class="hidden lg:block lg:col-span-7">
                @foreach ($pembayaranAntrean as $item)
                    @php
                        $pembayaran = $item['pembayaran'];
                        $penjualan = $item['penjualan'];
                        $details = $item['penjualan_detail'];
                        $pelanggan = $item['pengguna'];
                        $buktiUrl = asset($item['bukti_bayar']['file']);
                        $metodeKey = strtolower($pembayaran['metode']);
                        $metodeLabel = $metodeKey === 'qris' ? 'QRIS' : 'Transfer';
                        $badgeVariant = $metodeKey === 'qris' ? 'accent' : 'cream';
                        $nominalFormatted = 'Rp ' . number_format($pembayaran['jumlah'], 0, ',', '.');
                        $isAmbilDiToko = $penjualan['pengambilan'] === 'ambil';
                    @endphp

                    <article
                        data-detail-id="{{ $pembayaran['id'] }}"
                        class="detail-panel bg-white rounded-md border border-outline-variant shadow-card flex flex-col lg:h-[calc(100vh-11.5rem)] overflow-hidden {{ $loop->first ? '' : 'hidden' }}"
                    >
                        <div class="flex-1 overflow-y-auto p-6 flex flex-col gap-5">
                            {{-- Header Detail --}}
                            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant pb-4">
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-mono text-mono-sm font-medium text-on-surface-variant tabular-nums">
                                        {{ $penjualan['no_faktur'] }}
                                    </span>
                                    <h2 class="font-display text-headline-md font-bold text-primary-dark truncate">
                                        {{ $pelanggan['nama'] }}
                                    </h2>
                                </div>
                                <x-owner.status-badge :variant="$badgeVariant" size="md">
                                    {{ $metodeLabel }} • {{ $item['waktu_lalu'] }}
                                </x-owner.status-badge>
                            </header>

                            {{-- Gambar Bukti Besar + Tombol Zoom --}}
                            <div class="relative rounded-md overflow-hidden border border-outline-variant bg-mint">
                                <img
                                    src="{{ $buktiUrl }}"
                                    alt="Bukti pembayaran {{ $metodeLabel }} pesanan {{ $penjualan['no_faktur'] }}"
                                    class="w-full h-64 object-cover"
                                >
                                <button
                                    type="button"
                                    class="js-open-lightbox absolute bottom-3 right-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-primary-dark text-white text-label-md font-semibold shadow-md transition-colors duration-state-change hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                                    data-img-src="{{ $buktiUrl }}"
                                    data-img-caption="{{ $penjualan['no_faktur'] }} • {{ $pelanggan['nama'] }} ({{ $metodeLabel }} {{ $nominalFormatted }})"
                                >
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">zoom_in</span>
                                    <span>Perbesar</span>
                                </button>
                            </div>

                            {{-- Informasi Pelanggan & Pengambilan / Alamat Antar --}}
                            <div class="bg-cream rounded-md p-4 flex flex-col gap-1">
                                <span class="text-label-md font-semibold text-primary-dark">
                                    Informasi Pelanggan &amp; {{ $isAmbilDiToko ? 'Pengambilan' : 'Alamat Antar' }}
                                </span>
                                <p class="text-body-md font-medium text-primary-dark">
                                    {{ $pelanggan['nama'] }} • {{ $pelanggan['no_hp'] }}
                                </p>
                                @if ($isAmbilDiToko)
                                    <p class="text-label-lg font-semibold text-primary">
                                        Ambil di toko
                                    </p>
                                @else
                                    @if (!empty($penjualan['nama_penerima']) && $penjualan['nama_penerima'] !== $pelanggan['nama'])
                                        <p class="text-body-sm text-on-surface-variant">
                                            Penerima: {{ $penjualan['nama_penerima'] }} ({{ $penjualan['no_hp_penerima'] }})
                                        </p>
                                    @endif
                                    <p class="text-body-md text-on-surface-variant">
                                        {{ $penjualan['alamat_antar'] }}
                                    </p>
                                @endif
                            </div>

                            {{-- Tabel Ringkasan Pesanan --}}
                            <div class="flex flex-col gap-2">
                                <h3 class="font-display text-title-md font-semibold text-primary-dark">
                                    Ringkasan Pesanan
                                </h3>
                                <div class="border border-outline-variant rounded-md overflow-x-auto">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr class="border-b border-outline-variant bg-mint">
                                                <th scope="col" class="px-3 py-2 text-label-sm font-semibold text-primary-dark">Produk</th>
                                                <th scope="col" class="px-3 py-2 text-label-sm font-semibold text-primary-dark">Satuan</th>
                                                <th scope="col" class="px-3 py-2 text-label-sm font-semibold text-primary-dark text-right">Qty</th>
                                                <th scope="col" class="px-3 py-2 text-label-sm font-semibold text-primary-dark text-right">Harga</th>
                                                <th scope="col" class="px-3 py-2 text-label-sm font-semibold text-primary-dark text-right">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-outline-variant">
                                            @foreach ($details as $detail)
                                                <tr>
                                                    <td class="px-3 py-2.5 text-body-md text-on-surface">{{ $detail['nama_barang'] }}</td>
                                                    <td class="px-3 py-2.5 text-body-md text-on-surface-variant capitalize">{{ $detail['nama_satuan'] }}</td>
                                                    <td class="px-3 py-2.5 text-right text-body-md text-on-surface tabular-nums">{{ $detail['jumlah'] }}</td>
                                                    <td class="px-3 py-2.5 text-right text-body-md text-on-surface-variant tabular-nums whitespace-nowrap">
                                                        Rp {{ number_format($detail['harga'], 0, ',', '.') }}
                                                    </td>
                                                    <td class="px-3 py-2.5 text-right text-body-md font-medium text-primary-dark tabular-nums whitespace-nowrap">
                                                        Rp {{ number_format($detail['subtotal'], 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="border-t border-outline-variant bg-mint">
                                            <tr>
                                                <td colspan="4" class="px-3 py-1.5 text-body-sm text-on-surface-variant text-right">Subtotal</td>
                                                <td class="px-3 py-1.5 text-right text-body-md font-medium text-primary-dark tabular-nums whitespace-nowrap">
                                                    Rp {{ number_format($penjualan['subtotal'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="4" class="px-3 py-1.5 text-body-sm text-on-surface-variant text-right">Ongkir</td>
                                                <td class="px-3 py-1.5 text-right text-body-md font-medium text-primary-dark tabular-nums whitespace-nowrap">
                                                    Rp {{ number_format($penjualan['ongkir'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            @if ($penjualan['potongan_poin'] > 0)
                                                <tr>
                                                    <td colspan="4" class="px-3 py-1.5 text-body-sm text-on-surface-variant text-right">Potongan Poin</td>
                                                    <td class="px-3 py-1.5 text-right text-body-md font-medium text-primary-dark tabular-nums whitespace-nowrap">
                                                        -Rp {{ number_format($penjualan['potongan_poin'], 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endif
                                            <tr class="border-t border-outline-variant">
                                                <td colspan="4" class="px-3 py-2 text-label-lg font-semibold text-primary-dark text-right">Total</td>
                                                <td class="px-3 py-2 text-right font-display text-title-md font-bold text-primary-dark tabular-nums whitespace-nowrap">
                                                    Rp {{ number_format($penjualan['total'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                            @if ($pembayaran['jumlah'] !== $penjualan['total'])
                                                <tr class="border-t border-outline-variant bg-cream">
                                                    <td colspan="4" class="px-3 py-2 text-label-md font-semibold text-primary-dark text-right">
                                                        Nominal {{ $metodeLabel }} yang Diverifikasi
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-display text-title-md font-bold text-primary-dark tabular-nums whitespace-nowrap">
                                                        {{ $nominalFormatted }}
                                                    </td>
                                                </tr>
                                            @endif
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Sticky Footer Aksi --}}
                        <footer class="sticky bottom-0 bg-white border-t border-outline-variant px-6 py-4 grid grid-cols-2 gap-3 shrink-0">
                            {{-- TODO backend: route verifikasi setujui --}}
                            <form method="POST" action="#">
                                @csrf
                                <input type="hidden" name="pembayaran_id" value="{{ $pembayaran['id'] }}">
                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded bg-primary text-white text-label-lg font-semibold transition-colors duration-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary active:scale-[0.98]"
                                >
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                                    <span>Setujui</span>
                                </button>
                            </form>

                            <button
                                type="button"
                                class="js-open-reject w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded bg-white text-danger border border-danger text-label-lg font-semibold transition-colors duration-state-change hover:bg-danger/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger active:scale-[0.98]"
                                data-pembayaran-id="{{ $pembayaran['id'] }}"
                                data-no-faktur="{{ $penjualan['no_faktur'] }}"
                                data-pelanggan="{{ $pelanggan['nama'] }}"
                            >
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span>
                                <span>Tolak</span>
                            </button>
                        </footer>
                    </article>
                @endforeach

                {{-- Empty state panel detail saat filter tidak memiliki hasil --}}
                <div
                    id="detail-filter-empty"
                    class="hidden bg-white rounded-md border border-outline-variant shadow-card lg:h-[calc(100vh-11.5rem)] p-8 text-center"
                >
                    <div class="h-full flex flex-col items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">receipt_long</span>
                        <p class="text-body-md font-medium text-primary-dark">
                            Tidak ada bukti pembayaran untuk filter ini
                        </p>
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- Lightbox Bukti Pembayaran (Dipakai Mobile Thumbnail & Desktop Zoom) --}}
    <x-owner.proof-lightbox />

    {{-- Modal / Bottom Sheet Tolak Pembayaran (Responsif satu markup) --}}
    <x-owner.reject-modal />
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Mobile notification popover (serupa dengan dashboard)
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

            const filterChips = document.querySelectorAll('.js-filter-chip');
            const queueItems = document.querySelectorAll('.verification-item');
            const detailPanels = document.querySelectorAll('.detail-panel');
            const searchInput = document.getElementById('queue-search');
            const queueEmpty = document.getElementById('queue-filter-empty');
            const detailEmpty = document.getElementById('detail-filter-empty');

            let activeMetode = 'semua';
            let selectedId = queueItems.length > 0 ? queueItems[0].getAttribute('data-id') : null;

            const selectedDesktopClasses = ['lg:bg-cream', 'lg:border-2', 'lg:border-primary'];
            const unselectedDesktopClasses = ['lg:bg-white', 'lg:border', 'lg:border-outline-variant', 'lg:hover:bg-cream'];

            function selectQueueItem(id) {
                selectedId = id;

                queueItems.forEach(function (item) {
                    const card = item.querySelector('.verification-card');
                    if (!card) return;
                    const isSelected = item.getAttribute('data-id') === id;
                    card.setAttribute('aria-pressed', isSelected ? 'true' : 'false');

                    selectedDesktopClasses.forEach(function (cls) {
                        card.classList.toggle(cls, isSelected);
                    });
                    unselectedDesktopClasses.forEach(function (cls) {
                        card.classList.toggle(cls, !isSelected);
                    });
                });

                detailPanels.forEach(function (panel) {
                    const isMatch = id !== null && panel.getAttribute('data-detail-id') === id;
                    panel.classList.toggle('hidden', !isMatch);
                });
            }

            function applyFilters() {
                const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
                let visibleCount = 0;
                let firstVisibleId = null;
                let isSelectedVisible = false;

                queueItems.forEach(function (item) {
                    const metode = item.getAttribute('data-metode') || '';
                    const searchText = item.getAttribute('data-search') || '';
                    const matchMetode = activeMetode === 'semua' || metode === activeMetode;
                    const matchSearch = !query || searchText.includes(query);
                    const shouldShow = matchMetode && matchSearch;

                    item.classList.toggle('hidden', !shouldShow);

                    if (shouldShow) {
                        visibleCount += 1;
                        const itemId = item.getAttribute('data-id');
                        if (firstVisibleId === null) firstVisibleId = itemId;
                        if (itemId === selectedId) isSelectedVisible = true;
                    }
                });

                if (queueEmpty) {
                    queueEmpty.classList.toggle('hidden', visibleCount > 0);
                }
                if (detailEmpty) {
                    detailEmpty.classList.toggle('hidden', visibleCount > 0);
                }

                if (visibleCount === 0) {
                    selectQueueItem(null);
                } else if (!isSelectedVisible) {
                    selectQueueItem(firstVisibleId);
                } else {
                    selectQueueItem(selectedId);
                }
            }

            filterChips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    activeMetode = chip.getAttribute('data-filter') || 'semua';

                    filterChips.forEach(function (c) {
                        const isSelected = c === chip;
                        c.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                        c.classList.toggle('bg-primary', isSelected);
                        c.classList.toggle('text-white', isSelected);
                        c.classList.toggle('border-transparent', isSelected);
                        c.classList.toggle('bg-white', !isSelected);
                        c.classList.toggle('text-on-surface', !isSelected);
                        c.classList.toggle('border-outline-variant', !isSelected);
                        c.classList.toggle('hover:bg-cream', !isSelected);
                    });

                    applyFilters();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', applyFilters);
            }

            queueItems.forEach(function (item) {
                const card = item.querySelector('.verification-card');
                if (!card) return;

                card.addEventListener('click', function (event) {
                    if (event.target.closest('.js-open-lightbox')) return;
                    selectQueueItem(item.getAttribute('data-id'));
                });

                card.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        if (event.target.closest('.js-open-lightbox')) return;
                        event.preventDefault();
                        selectQueueItem(item.getAttribute('data-id'));
                    }
                });
            });

            // Lightbox Bukti Pembayaran
            const lightbox = document.getElementById('proof-lightbox');
            const lightboxImg = document.getElementById('proof-lightbox-img');
            const lightboxTitle = document.getElementById('proof-lightbox-title');
            const lightboxClose = document.getElementById('proof-lightbox-close');

            function syncBodyScroll() {
                const lightboxOpen = lightbox && !lightbox.classList.contains('hidden');
                const rejectOpen = rejectModal && !rejectModal.classList.contains('hidden');
                document.body.style.overflow = (lightboxOpen || rejectOpen) ? 'hidden' : '';
            }

            function openLightbox(src, caption) {
                if (!lightbox || !lightboxImg) return;
                lightboxImg.src = src;
                if (lightboxTitle) {
                    lightboxTitle.textContent = caption || 'Pratinjau Bukti Pembayaran';
                }
                lightbox.classList.remove('hidden');
                syncBodyScroll();
                if (lightboxClose) lightboxClose.focus();
            }

            function closeLightbox() {
                if (!lightbox) return;
                lightbox.classList.add('hidden');
                if (lightboxImg) lightboxImg.src = '';
                syncBodyScroll();
            }

            document.querySelectorAll('.js-open-lightbox').forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    event.stopPropagation();
                    openLightbox(
                        btn.getAttribute('data-img-src') || '',
                        btn.getAttribute('data-img-caption') || ''
                    );
                });
            });

            if (lightboxClose) {
                lightboxClose.addEventListener('click', closeLightbox);
            }
            if (lightbox) {
                lightbox.addEventListener('click', function (event) {
                    if (event.target === lightbox) closeLightbox();
                });
            }

            // Modal / Bottom Sheet Tolak Pembayaran
            const rejectModal = document.getElementById('reject-modal');
            const rejectForm = document.getElementById('reject-modal-form');
            const rejectSubtitle = document.getElementById('reject-modal-subtitle');
            const rejectIdInput = document.getElementById('reject-pembayaran-id');
            const rejectTextarea = document.getElementById('reject-alasan-tolak');
            const rejectCharCount = document.getElementById('reject-char-count');
            const rejectErrorMsg = document.getElementById('reject-error-msg');
            const rejectSubmitBtn = document.getElementById('reject-submit-btn');
            const rejectCloseBtn = document.getElementById('reject-modal-close');
            const rejectCancelBtn = document.getElementById('reject-modal-cancel');

            function updateRejectState() {
                if (!rejectTextarea) return;
                const rawVal = rejectTextarea.value;
                const trimmed = rawVal.trim();
                if (rejectCharCount) {
                    rejectCharCount.textContent = rawVal.length + '/255';
                }
                if (rejectSubmitBtn) {
                    rejectSubmitBtn.disabled = trimmed.length === 0;
                }
                if (trimmed.length > 0 && rejectErrorMsg) {
                    rejectErrorMsg.classList.add('hidden');
                }
            }

            function openRejectModal(pembayaranId, noFaktur, pelanggan) {
                if (!rejectModal) return;
                if (rejectIdInput) rejectIdInput.value = pembayaranId;
                if (rejectSubtitle) rejectSubtitle.textContent = noFaktur + ' • ' + pelanggan;
                if (rejectTextarea) rejectTextarea.value = '';
                if (rejectErrorMsg) rejectErrorMsg.classList.add('hidden');
                updateRejectState();
                rejectModal.classList.remove('hidden');
                syncBodyScroll();
                if (rejectTextarea) rejectTextarea.focus();
            }

            function closeRejectModal() {
                if (!rejectModal) return;
                rejectModal.classList.add('hidden');
                syncBodyScroll();
            }

            document.querySelectorAll('.js-open-reject').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openRejectModal(
                        btn.getAttribute('data-pembayaran-id') || '',
                        btn.getAttribute('data-no-faktur') || '',
                        btn.getAttribute('data-pelanggan') || ''
                    );
                });
            });

            if (rejectTextarea) {
                rejectTextarea.addEventListener('input', updateRejectState);
            }
            if (rejectCloseBtn) {
                rejectCloseBtn.addEventListener('click', closeRejectModal);
            }
            if (rejectCancelBtn) {
                rejectCancelBtn.addEventListener('click', closeRejectModal);
            }
            if (rejectModal) {
                rejectModal.addEventListener('click', function (event) {
                    if (event.target === rejectModal) closeRejectModal();
                });
            }
            if (rejectForm) {
                rejectForm.addEventListener('submit', function (event) {
                    if (!rejectTextarea || rejectTextarea.value.trim().length === 0) {
                        event.preventDefault();
                        if (rejectErrorMsg) rejectErrorMsg.classList.remove('hidden');
                        if (rejectTextarea) rejectTextarea.focus();
                    }
                });
            }

            // Tutup dialog dengan tombol Esc
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                if (lightbox && !lightbox.classList.contains('hidden')) {
                    closeLightbox();
                } else if (rejectModal && !rejectModal.classList.contains('hidden')) {
                    closeRejectModal();
                }
            });
        });
    </script>
@endpush
