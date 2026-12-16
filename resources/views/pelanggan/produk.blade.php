@extends('layouts.pelanggan')

{{--
    Katalog / hasil cari (F1). Query: q (cari nama/brand/ukuran), kategori (id), urut (terlaris|termurah|termahal|nama).
    Filter, urutan, dan paginate(20) di KatalogController@index. Produk habis tetap tampil (redup) di urutan paling bawah.
    Kategori: HP = chip yang digeser, laptop = daftar di samping kiri. Acuan gaya: foto mitra (16 Des 2026); foto itu tidak memuat layar katalog.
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
    // Ganti kategori selalu kembali ke halaman 1 (page=3 di kategori baru bisa kosong); kata cari & urutan tetap
    $opsiKategori = collect([['id' => null, 'nama' => 'Semua Produk', 'ikon' => 'apps']])
        ->concat(collect($kategori)->sortBy('id'))
        ->map(fn ($k) => $k + [
            'aktif' => ($kategoriAktif['id'] ?? null) === $k['id'],
            'url' => request()->fullUrlWithQuery(['kategori' => $k['id'], 'page' => null]),
        ]);
@endphp

@section('title', $judul . ' — Sumber Hemart')
@section('active_nav', 'kategori')

@section('content')
    <div class="lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8 lg:items-start">
        {{-- ================= Kategori: laptop (samping) ================= --}}
        <nav aria-label="Kategori" class="hidden lg:block sticky top-26 max-h-[calc(100dvh-8rem)] overflow-y-auto bg-white rounded-md shadow-card p-2">
            <p class="px-3 pt-2 pb-2 font-display text-title-md text-on-surface">Kategori</p>
            <ul class="flex flex-col gap-0.5">
                @foreach ($opsiKategori as $k)
                    <li>
                        <a href="{{ $k['url'] }}" @if ($k['aktif']) aria-current="true" @endif class="flex items-center gap-3 px-3 py-2 rounded text-label-lg transition-colors duration-state-change {{ $k['aktif'] ? 'bg-primary text-white' : 'text-on-surface hover:bg-mint' }}">
                            <span class="material-symbols-outlined text-[20px] {{ $k['aktif'] ? '' : 'text-primary' }}" aria-hidden="true">{{ $k['ikon'] }}</span>
                            {{ $k['nama'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="min-w-0 flex flex-col gap-4">
            {{-- ================= Kategori: HP & tablet (geser) ================= --}}
            <nav id="geser-kategori" aria-label="Kategori" class="lg:hidden flex gap-2 overflow-x-auto -mx-4 px-4 [scrollbar-width:none]">
                @foreach ($opsiKategori as $k)
                    <a href="{{ $k['url'] }}" @if ($k['aktif']) aria-current="true" @endif class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-full border text-label-md transition-colors duration-state-change {{ $k['aktif'] ? 'bg-primary border-primary text-white' : 'bg-white border-outline-variant text-on-surface hover:border-primary' }}">
                        <span class="material-symbols-outlined text-[18px] {{ $k['aktif'] ? '' : 'text-primary' }}" aria-hidden="true">{{ $k['ikon'] }}</span>
                        {{ $k['id'] === null ? 'Semua' : $k['nama'] }}
                    </a>
                @endforeach
            </nav>

            <header class="flex items-end justify-between gap-3">
                <div class="flex flex-col min-w-0">
                    <h1 class="font-display text-headline-lg text-on-surface line-clamp-2 break-words">{{ $judul }}</h1>
                    <p class="text-body-sm text-on-surface-variant">
                        {{ number_format($paginator->total(), 0, ',', '.') }} produk{{ $q !== '' && $kategoriAktif ? ' di ' . $kategoriAktif['nama'] : '' }}
                        @if ($q !== '')
                            · <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}" class="py-2 text-label-md text-primary hover:underline">Hapus pencarian</a>
                        @endif
                    </p>
                </div>
                <form method="GET" action="{{ route('pelanggan.produk') }}" class="shrink-0 flex items-center gap-2">
                    @if ($q !== '')
                        <input type="hidden" name="q" value="{{ $q }}">
                    @endif
                    @if ($kategoriAktif)
                        <input type="hidden" name="kategori" value="{{ $kategoriId }}">
                    @endif
                    <label for="urut" class="sr-only sm:not-sr-only text-label-md text-on-surface-variant">Urutkan</label>
                    <select id="urut" name="urut" onchange="this.form.submit()" class="rounded border border-outline bg-white px-2 sm:px-3 py-2 text-body-md focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        @foreach ($urutOpsi as $k => $teks)
                            <option value="{{ $k }}" @selected($urut === $k)>{{ $teks }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="px-3 py-1.5 rounded bg-primary text-white text-label-md">Terapkan</button></noscript>
                </form>
            </header>

            @if (count($produk) === 0)
                <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
                    <span class="w-20 h-20 rounded-full bg-cream text-primary-dark flex items-center justify-center"><span class="material-symbols-outlined text-[40px]" aria-hidden="true">search_off</span></span>
                    <p class="text-body-md text-on-surface-variant">
                        @if ($q !== '')
                            Tidak ada produk yang cocok dengan "{{ $q }}"{{ $kategoriAktif ? ' di ' . $kategoriAktif['nama'] : '' }}. Coba kata lain, mis. merek atau ukurannya.
                        @else
                            Belum ada produk di kategori ini.
                        @endif
                    </p>
                    <a href="{{ route('pelanggan.produk') }}" class="px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Lihat Semua Produk</a>
                </div>
            @else
                <ul class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 lg:gap-4">
                    @foreach ($produk as $p)
                        <li><x-pelanggan.kartu-produk :produk="$p" :ikon="$ikonKategori[$p['kategori_id']] ?? 'shopping_basket'" /></li>
                    @endforeach
                </ul>
                @if ($paginator->hasPages())
                    <x-owner.paginasi :paginator="$paginator" satuan="produk" />
                @endif
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // HP: kategori yang aktif langsung terlihat di deretan chip
        (function () {
            const wadah = document.getElementById('geser-kategori');
            const aktif = wadah.querySelector('[aria-current]');
            if (aktif) wadah.scrollLeft = aktif.offsetLeft - (wadah.clientWidth - aktif.offsetWidth) / 2;
        })();
    </script>
@endpush
