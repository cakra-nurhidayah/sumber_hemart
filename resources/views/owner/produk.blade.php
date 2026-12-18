@extends('layouts.owner')

@php
    $storeLocation = 'Sumber Hemart • Subang';

    $kategoriById = array_column($kategori, 'nama', 'id');

    // Status stok (D9): habis jika 0, menipis jika <= stok_minimum, selain itu aman.
    // Catatan backend: logika ini sebaiknya pindah ke accessor model Varian.
    $statusStok = function (array $v): array {
        if (! ($v['aktif'] ?? true)) {
            return ['label' => 'Nonaktif', 'variant' => 'cream'];
        }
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
            'search' => strtolower(implode(' ', array_filter([
                $v['produk']['nama'], $v['produk']['merek'], $v['ukuran'], $v['sku'], ...$v['barcode'],
            ]))),
        ];
    };

    $baris = array_map($siapkanBaris, $varian);
@endphp

@section('title', 'Kelola Produk — Sumber Hemart')
@section('active_nav', 'produk')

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
                    {{ number_format($jumlahProduk, 0, ',', '.') }} produk, {{ number_format($jumlahVarian, 0, ',', '.') }} varian ukuran. Satu baris di bawah = satu ukuran.
                </p>
            </div>

            <div class="hidden lg:flex items-center gap-2">
                <a href="{{ route('owner.produk.harga') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded bg-white text-primary border border-primary text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sell</span>
                    Ubah Harga
                </a>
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
        <a href="{{ route('owner.produk.harga') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-white text-primary border border-primary text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sell</span>
            Ubah Harga
        </a>
        <a href="{{ route('owner.produk.impor') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-white text-primary border border-primary text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-cream">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span>
            Impor CSV
        </a>
        <a href="{{ route('owner.produk.tambah') }}" class="col-span-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-primary text-white text-label-lg font-semibold transition-colors duration-state-change ease-state-change hover:bg-primary-dark">
            + Tambah Produk
        </a>
    </div>

    {{-- Pencarian & Filter Kategori --}}
    <form method="GET" action="{{ route('owner.produk') }}" role="search" aria-label="Pencarian dan filter produk" class="bg-white rounded-md p-3 shadow-card flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input
                id="product-search"
                type="search"
                name="q"
                value="{{ $q }}"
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
                    <option value="{{ $k['id'] }}" @selected($kategoriId === $k['id'])>{{ $k['nama'] }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="sr-only">Cari</button>
    </form>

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
                                <a href="{{ route('owner.produk.edit', $v['produk_id']) }}#varian-{{ $v['id'] }}" class="inline-flex px-3 py-1.5 -my-1.5 rounded border border-primary text-label-md text-primary hover:bg-cream">Edit</a>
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
                            <a href="{{ route('owner.produk.edit', $v['produk_id']) }}#varian-{{ $v['id'] }}" class="inline-flex items-center px-4 py-2 rounded border border-primary text-label-md text-primary hover:bg-cream">Edit</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- Hasil filter kosong --}}
        <div id="product-empty" class="{{ count($baris) ? 'hidden' : 'flex' }} px-4 py-10 flex-col items-center gap-2 text-center">
            @if ($jumlahVarian === 0)
                <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">inventory_2</span>
                <p class="text-body-md text-on-surface-variant">Belum ada produk. Mulai dengan Tambah Produk, atau Impor CSV untuk banyak produk sekaligus.</p>
            @else
                <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">search_off</span>
                <p class="text-body-md text-on-surface-variant">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</p>
            @endif
        </div>

        {{-- Paginasi --}}
        @if ($paginasi)
            <x-owner.paginasi :paginator="$paginasi" satuan="varian" label="Navigasi halaman produk" />
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        // Pencarian & filter lewat query (?q=&kategori_id=). Ganti kategori langsung menyaring.
        document.getElementById('category-filter')?.addEventListener('change', function () {
            this.form.submit();
        });
    </script>
@endpush
