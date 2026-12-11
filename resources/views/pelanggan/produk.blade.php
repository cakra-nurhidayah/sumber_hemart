@extends('layouts.pelanggan')

{{--
    Katalog / hasil cari (F1). Query: q (cari nama/brand/ukuran), kategori (id), urut (terlaris|termurah|termahal|nama).
    Filter, urutan, dan paginate(20) di KatalogController@index. Produk habis tetap tampil (redup) di urutan paling bawah.
--}}

@php
    // Dari KatalogController@index: $kategori, $produk (halaman ini, sudah diformat), $paginator

    $q = trim((string) request('q', ''));
    $kategoriId = (int) request('kategori');
    $kategoriAktif = collect($kategori)->firstWhere('id', $kategoriId);
    $urutOpsi = ['terlaris' => 'Paling laris', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal', 'nama' => 'Nama A–Z'];
    $urut = array_key_exists((string) request('urut'), $urutOpsi) ? request('urut') : 'terlaris';

    $ikonKategori = collect($kategori)->pluck('ikon', 'id')->all();
    $judul = $q !== '' ? 'Hasil cari "' . $q . '"' : ($kategoriAktif['nama'] ?? 'Semua Produk');
    $kelasChip = fn (bool $aktif): string => 'shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-label-md transition-colors duration-state-change '
        . ($aktif ? 'bg-primary border-primary text-white' : 'bg-white border-outline text-on-surface-variant hover:border-primary');
@endphp

@section('title', $judul . ' — Sumber Hemart')
@section('active_nav', 'beranda')

@section('content')
    <div class="flex flex-col gap-4">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-col min-w-0">
                <h1 class="font-display text-headline-lg text-primary-dark truncate">{{ $judul }}</h1>
                <p class="text-body-sm text-on-surface-variant">{{ number_format($paginator->total(), 0, ',', '.') }} produk</p>
            </div>
            <form method="GET" action="{{ route('pelanggan.produk') }}" class="flex items-center gap-2">
                @if ($q !== '')
                    <input type="hidden" name="q" value="{{ $q }}">
                @endif
                @if ($kategoriAktif)
                    <input type="hidden" name="kategori" value="{{ $kategoriId }}">
                @endif
                <label for="urut" class="text-label-md text-on-surface-variant">Urutkan</label>
                <select id="urut" name="urut" onchange="this.form.submit()" class="rounded border border-outline bg-white px-3 py-1.5 text-body-md focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    @foreach ($urutOpsi as $k => $teks)
                        <option value="{{ $k }}" @selected($urut === $k)>{{ $teks }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="px-3 py-1.5 rounded bg-primary text-white text-label-md">Terapkan</button></noscript>
            </form>
        </header>

        <nav aria-label="Kategori" class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 lg:mx-0 lg:px-0 lg:flex-wrap [scrollbar-width:none]">
            <a href="{{ request()->fullUrlWithQuery(['kategori' => null]) }}" @if (!$kategoriAktif) aria-current="true" @endif class="{{ $kelasChip(!$kategoriAktif) }}">Semua</a>
            @foreach ($kategori as $k)
                <a href="{{ request()->fullUrlWithQuery(['kategori' => $k['id']]) }}" @if ($kategoriId === $k['id']) aria-current="true" @endif class="{{ $kelasChip($kategoriId === $k['id']) }}">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $k['ikon'] }}</span>
                    {{ $k['nama'] }}
                </a>
            @endforeach
        </nav>

        @if (count($produk) === 0)
            <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
                <span class="material-symbols-outlined text-[48px] text-on-surface-variant/50" aria-hidden="true">search_off</span>
                <p class="text-body-md text-on-surface-variant">
                    @if ($q !== '')
                        Tidak ada produk yang cocok dengan "{{ $q }}"{{ $kategoriAktif ? ' di ' . $kategoriAktif['nama'] : '' }}. Coba kata lain, mis. merek atau ukurannya.
                    @else
                        Belum ada produk di kategori ini.
                    @endif
                </p>
                <a href="{{ route('pelanggan.produk') }}" class="px-4 py-2 rounded border border-outline text-label-lg text-primary-dark hover:bg-mint">Lihat semua produk</a>
            </div>
        @else
            <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                @foreach ($produk as $p)
                    <li><x-pelanggan.kartu-produk :produk="$p" :ikon="$ikonKategori[$p['kategori_id']] ?? 'shopping_basket'" /></li>
                @endforeach
            </ul>
            @if ($paginator->hasPages())
                <x-owner.paginasi :paginator="$paginator" satuan="produk" />
            @endif
        @endif
    </div>
@endsection
