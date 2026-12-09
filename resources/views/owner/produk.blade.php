@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $storeLocation = $storeLocation ?? 'Sumber Hemart • Subang';
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (Kategori::orderBy('nama')->get())
    $kategori = $kategori ?? [
        ['id' => 1, 'nama' => 'Sembako'],
        ['id' => 2, 'nama' => 'Minuman'],
        ['id' => 3, 'nama' => 'Makanan Ringan'],
        ['id' => 4, 'nama' => 'Kebutuhan Rumah'],
    ];

    // DUMMY: nanti diganti dari controller (varian join produk, kategori, satuan, barcode; dipaginasi 10 per halaman)
    // Satu baris = satu varian (B2). Stok dalam satuan terkecil (D1). Harga yang tampil = harga satuan utama.
    $varian = $varian ?? [
        [
            'id' => 1, 'sku' => 'SH-ROT-0104', 'ukuran' => '250 ml', 'stok' => 34, 'stok_minimum' => 10,
            'produk' => ['nama' => 'Sari Roti', 'merek' => 'Sari Roti', 'kategori_id' => 3],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 6500, 'utama' => 1]],
            'barcode' => ['8992761110012'],
        ],
        [
            'id' => 2, 'sku' => 'SH-SMB-0012', 'ukuran' => '1000 ml', 'stok' => 6, 'stok_minimum' => 10,
            'produk' => ['nama' => 'Minyak Goreng', 'merek' => 'Bimoli', 'kategori_id' => 1],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 18500, 'utama' => 1]],
            'barcode' => ['8992753101201'],
        ],
        [
            'id' => 3, 'sku' => 'SH-SMB-0001', 'ukuran' => '5 kg', 'stok' => 28, 'stok_minimum' => 5,
            'produk' => ['nama' => 'Beras Pandan Wangi', 'merek' => null, 'kategori_id' => 1],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 74000, 'utama' => 1]],
            'barcode' => ['8991002100015'],
        ],
        [
            'id' => 4, 'sku' => 'SH-MIN-0088', 'ukuran' => '165 g', 'stok' => 0, 'stok_minimum' => 10,
            'produk' => ['nama' => 'Kopi Bubuk Kapal Api', 'merek' => 'Kapal Api', 'kategori_id' => 2],
            'satuan' => [
                ['nama' => 'eceran', 'isi' => 1, 'harga' => 15200, 'utama' => 1],
                ['nama' => 'rencengan', 'isi' => 10, 'harga' => 148000, 'utama' => 0],
            ],
            'barcode' => ['8991002101111'],
        ],
        [
            'id' => 5, 'sku' => 'SH-MKN-0215', 'ukuran' => '85 g', 'stok' => 120, 'stok_minimum' => 40,
            'produk' => ['nama' => 'Mi Instan Goreng', 'merek' => 'Indomie', 'kategori_id' => 3],
            'satuan' => [
                ['nama' => 'eceran', 'isi' => 1, 'harga' => 3100, 'utama' => 1],
                ['nama' => 'rencengan', 'isi' => 10, 'harga' => 30000, 'utama' => 0],
            ],
            'barcode' => ['8992388101015'],
        ],
        [
            'id' => 6, 'sku' => 'SH-MIN-0041', 'ukuran' => '350 ml', 'stok' => 5, 'stok_minimum' => 12,
            'produk' => ['nama' => 'Teh Botol Sosro', 'merek' => 'Sosro', 'kategori_id' => 2],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 4500, 'utama' => 1]],
            'barcode' => ['8996001300114'],
        ],
        [
            'id' => 7, 'sku' => 'SH-SMB-0005', 'ukuran' => '1 kg', 'stok' => 42, 'stok_minimum' => 10,
            'produk' => ['nama' => 'Gula Pasir', 'merek' => 'Gulaku', 'kategori_id' => 1],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 17500, 'utama' => 1]],
            'barcode' => ['8991906101012'],
        ],
        [
            'id' => 8, 'sku' => 'SH-RMH-0033', 'ukuran' => '750 ml', 'stok' => 0, 'stok_minimum' => 6,
            'produk' => ['nama' => 'Sabun Cuci Piring', 'merek' => 'Sunlight', 'kategori_id' => 4],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 14000, 'utama' => 1]],
            'barcode' => ['8999999036423'],
        ],
        [
            'id' => 9, 'sku' => 'SH-MIN-0062', 'ukuran' => '1000 ml', 'stok' => 7, 'stok_minimum' => 12,
            'produk' => ['nama' => 'Susu UHT Full Cream', 'merek' => 'Ultra', 'kategori_id' => 2],
            'satuan' => [['nama' => 'eceran', 'isi' => 1, 'harga' => 19800, 'utama' => 1]],
            'barcode' => ['8998009010200'],
        ],
        [
            'id' => 10, 'sku' => 'SH-RMH-0019', 'ukuran' => '770 g', 'stok' => 19, 'stok_minimum' => 6,
            'produk' => ['nama' => 'Deterjen Bubuk', 'merek' => 'Rinso', 'kategori_id' => 4],
            'satuan' => [
                ['nama' => 'eceran', 'isi' => 1, 'harga' => 21500, 'utama' => 1],
                ['nama' => 'rencengan', 'isi' => 6, 'harga' => 126000, 'utama' => 0],
            ],
            'barcode' => ['8999999521011'],
        ],
    ];

    // DUMMY: nanti diganti dari paginator ($varian->total(), firstItem(), lastItem())
    $totalVarian = $totalVarian ?? 2048;
    $halamanAwal = 1;
    $halamanAkhir = 10;

    $kategoriById = array_column($kategori, 'nama', 'id');

    // Status stok (D9): habis jika 0, menipis jika <= stok_minimum, selain itu aman.
    // Catatan backend: logika ini sebaiknya pindah ke accessor model Varian.
    $statusStok = function (array $v): array {
        if ($v['stok'] <= 0) {
            return ['label' => 'Habis', 'variant' => 'danger'];
        }
        if ($v['stok'] <= $v['stok_minimum']) {
            return ['label' => 'Stok Menipis', 'variant' => 'accent'];
        }
        return ['label' => 'Aman', 'variant' => 'primary'];
    };

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');

    $siapkanBaris = function (array $v) use ($statusStok, $kategoriById): array {
        $satuanUtama = collect($v['satuan'])->firstWhere('utama', 1) ?? $v['satuan'][0];

        return $v + [
            'status' => $statusStok($v),
            'harga_utama' => $satuanUtama['harga'],
            'kategori_nama' => $kategoriById[$v['produk']['kategori_id']] ?? '-',
            // Teks pencarian sisi klien (hanya untuk tampilan dummy; backend nanti cari lewat query)
            'search' => strtolower(implode(' ', array_filter([
                $v['produk']['nama'], $v['produk']['merek'], $v['ukuran'], $v['sku'], ...$v['barcode'],
            ]))),
        ];
    };

    $baris = array_map($siapkanBaris, $varian);
@endphp

@section('title', 'Kelola Produk — Sumber Hemart')
@section('active_nav', 'produk')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex items-center gap-1 lg:hidden">
                    <span class="material-symbols-outlined text-[18px] text-accent" aria-hidden="true">storefront</span>
                    <span class="text-label-md font-semibold text-mint">{{ $storeLocation }}</span>
                </div>
                <h1 class="font-display text-headline-lg font-bold text-white lg:text-primary-dark">
                    Kelola Produk
                </h1>
                <p class="text-body-md text-mint lg:text-on-surface-variant">
                    Total <span class="tabular-nums">{{ number_format($totalVarian, 0, ',', '.') }}</span> produk terdaftar di katalog grosir dan minimarket
                </p>
            </div>

            <div class="hidden lg:flex items-center gap-2">
                <a href="{{ route('owner.produk.impor') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-white text-primary border border-primary text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span>
                    Impor CSV
                </a>
                <a href="{{ route('owner.produk.tambah') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-primary text-white text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    + Tambah Produk
                </a>
            </div>
        </div>
    </header>
@endsection

@section('content')
    {{-- Aksi (Mobile/Tablet) --}}
    <div class="grid grid-cols-2 gap-2 lg:hidden">
        <a href="{{ route('owner.produk.impor') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-white text-primary border border-primary text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span>
            Impor CSV
        </a>
        <a href="{{ route('owner.produk.tambah') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-primary text-white text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-primary-dark">
            + Tambah Produk
        </a>
    </div>

    {{-- Pencarian & Filter Kategori --}}
    {{-- Catatan backend: jadikan <form method="GET"> dengan name="q" dan name="kategori_id" supaya pencarian lewat query, bukan JS --}}
    <section aria-label="Pencarian dan filter produk" class="bg-white rounded-md p-3 shadow-card flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input
                id="product-search"
                type="search"
                name="q"
                placeholder="Cari nama produk, SKU, atau barcode..."
                aria-label="Cari nama produk, SKU, atau barcode"
                class="w-full pl-10 pr-3 py-2 rounded border border-outline bg-white text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
        </div>
        <div class="sm:w-56 shrink-0">
            <select
                id="category-filter"
                name="kategori_id"
                aria-label="Filter kategori produk"
                class="w-full px-3 py-2 rounded border border-outline bg-white text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
            >
                <option value="">Semua Kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k['id'] }}">{{ $k['nama'] }}</option>
                @endforeach
            </select>
        </div>
    </section>

    <section aria-label="Daftar produk" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
        {{-- Tabel (Desktop) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-cream">
                        <th scope="col" class="px-4 py-3 text-label-md font-semibold text-primary-dark">Produk</th>
                        <th scope="col" class="px-3 py-3 text-label-md font-semibold text-primary-dark">SKU</th>
                        <th scope="col" class="px-3 py-3 text-label-md font-semibold text-primary-dark">Satuan</th>
                        <th scope="col" class="px-3 py-3 text-label-md font-semibold text-primary-dark text-right">Harga</th>
                        <th scope="col" class="px-3 py-3 text-label-md font-semibold text-primary-dark text-right">Stok</th>
                        <th scope="col" class="px-3 py-3 text-label-md font-semibold text-primary-dark">Status</th>
                        <th scope="col" class="px-4 py-3 text-label-md font-semibold text-primary-dark text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @foreach ($baris as $v)
                        <tr
                            class="product-row hover:bg-mint/60 transition-colors duration-state-change"
                            data-kategori="{{ $v['produk']['kategori_id'] }}"
                            data-search="{{ $v['search'] }}"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-body-md text-on-surface">{{ $v['produk']['nama'] }}</span>
                                    @if ($v['ukuran'])
                                        <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm font-semibold whitespace-nowrap">{{ $v['ukuran'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3 font-mono text-mono-sm font-medium text-on-surface-variant">{{ $v['sku'] }}</td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-1 flex-wrap">
                                    @foreach ($v['satuan'] as $s)
                                        <x-owner.status-badge :variant="$s['utama'] ? 'mint' : 'cream'" size="sm">{{ ucfirst($s['nama']) }}</x-owner.status-badge>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right text-body-md text-primary-dark tabular-nums">{{ $rupiah($v['harga_utama']) }}</td>
                            <td class="px-3 py-3 text-right text-body-md tabular-nums {{ $v['stok'] <= 0 ? 'text-danger' : 'text-on-surface' }}">{{ number_format($v['stok'], 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                <x-owner.status-badge :variant="$v['status']['variant']" size="sm">{{ $v['status']['label'] }}</x-owner.status-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{-- TODO: ganti href dengan route edit varian ketika sudah tersedia --}}
                                <a href="{{ route('owner.produk.edit', $v['produk_id'] ?? $v['id']) }}#varian-{{ $v['id'] }}" class="text-label-md font-semibold text-primary hover:text-primary-dark">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu (Mobile/Tablet) --}}
        <ul class="lg:hidden divide-y divide-outline-variant">
            @foreach ($baris as $v)
                <li
                    class="product-row px-4 py-3 flex flex-col gap-2"
                    data-kategori="{{ $v['produk']['kategori_id'] }}"
                    data-search="{{ $v['search'] }}"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex flex-col gap-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-body-lg font-medium text-on-surface">{{ $v['produk']['nama'] }}</span>
                                @if ($v['ukuran'])
                                    <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm font-semibold whitespace-nowrap">{{ $v['ukuran'] }}</span>
                                @endif
                            </div>
                            <span class="font-mono text-mono-sm font-medium text-on-surface-variant">{{ $v['sku'] }} · {{ $v['kategori_nama'] }}</span>
                        </div>
                        <x-owner.status-badge :variant="$v['status']['variant']" size="sm">{{ $v['status']['label'] }}</x-owner.status-badge>
                    </div>

                    <div class="flex items-end justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <span class="font-display text-title-md font-semibold text-primary-dark tabular-nums">{{ $rupiah($v['harga_utama']) }}</span>
                            <div class="flex items-center gap-1 flex-wrap">
                                @foreach ($v['satuan'] as $s)
                                    <x-owner.status-badge :variant="$s['utama'] ? 'mint' : 'cream'" size="sm">{{ ucfirst($s['nama']) }}</x-owner.status-badge>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-body-sm text-on-surface-variant">
                                Stok
                                <span class="text-label-lg font-semibold tabular-nums {{ $v['stok'] <= 0 ? 'text-danger' : 'text-on-surface' }}">{{ number_format($v['stok'], 0, ',', '.') }}</span>
                            </span>
                            {{-- TODO: ganti href dengan route edit varian ketika sudah tersedia --}}
                            <a href="{{ route('owner.produk.edit', $v['produk_id'] ?? $v['id']) }}#varian-{{ $v['id'] }}" class="text-label-md font-semibold text-primary hover:text-primary-dark">Edit</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- Hasil filter kosong --}}
        <div id="product-empty" class="hidden px-4 py-10 flex-col items-center gap-2 text-center">
            <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">search_off</span>
            <p class="text-body-md text-on-surface-variant">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</p>
        </div>

        {{-- Paginasi --}}
        {{-- Catatan backend: ganti seluruh footer ini dengan {{ $varian->links() }} atau view paginasi custom --}}
        <footer class="border-t border-outline-variant px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <span class="text-body-sm text-on-surface-variant tabular-nums">
                Menampilkan {{ $halamanAwal }}–{{ $halamanAkhir }} dari {{ number_format($totalVarian, 0, ',', '.') }} produk
            </span>
            <nav aria-label="Navigasi halaman produk" class="flex items-center gap-1 flex-wrap">
                <button type="button" disabled class="px-2 py-1 rounded border border-outline-variant bg-mint text-on-surface-variant text-label-md font-semibold cursor-not-allowed">Sebelumnya</button>
                <a href="#" aria-current="page" class="inline-flex items-center justify-center w-8 h-8 rounded bg-primary text-white text-label-md tabular-nums">1</a>
                <a href="#" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant text-on-surface text-label-md hover:bg-cream tabular-nums">2</a>
                <a href="#" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant text-on-surface text-label-md hover:bg-cream tabular-nums">3</a>
                <span class="px-1 text-body-sm text-on-surface-variant">...</span>
                <a href="#" class="inline-flex items-center justify-center w-10 h-8 rounded border border-outline-variant text-on-surface text-label-md hover:bg-cream tabular-nums">205</a>
                <a href="#" class="px-2 py-1 rounded border border-outline-variant text-primary text-label-md font-semibold hover:bg-cream">Berikutnya</a>
            </nav>
        </footer>
    </section>
@endsection

@push('scripts')
    <script>
        // Filter sisi klien hanya untuk demo data dummy di halaman ini.
        // Dengan ±2.000 produk, backend harus memfilter lewat query (?q=&kategori_id=), bukan JS.
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('product-search');
            const categorySelect = document.getElementById('category-filter');
            const emptyState = document.getElementById('product-empty');
            const rows = document.querySelectorAll('.product-row');

            function applyFilters() {
                const query = searchInput.value.trim().toLowerCase();
                const kategori = categorySelect.value;
                let visibleDesktop = 0;

                rows.forEach(function (row) {
                    const matchesKategori = !kategori || row.dataset.kategori === kategori;
                    const matchesQuery = !query || (row.dataset.search || '').includes(query);
                    const visible = matchesKategori && matchesQuery;
                    row.classList.toggle('hidden', !visible);
                    if (visible && row.tagName === 'TR') visibleDesktop++;
                });

                emptyState.classList.toggle('hidden', visibleDesktop > 0);
                emptyState.classList.toggle('flex', visibleDesktop === 0);
            }

            searchInput.addEventListener('input', applyFilters);
            categorySelect.addEventListener('change', applyFilters);
        });
    </script>
@endpush
