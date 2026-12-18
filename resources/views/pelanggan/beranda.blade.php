@extends('layouts.pelanggan')

{{--
    Beranda pelanggan (F1, N2). Acuan: foto mitra "frontend user" (16 Des 2026) + token DESIGN.md.
    Urutan HP: pesanan berjalan (kalau login & ada) → kategori → banner (hanya kalau ada yang tayang) → info toko → produk pilihan → tukar minyak.
    Laptop: banner 16:9 dengan info toko di sampingnya naik ke atas kategori.
    Tamu boleh melihat semua isi beranda; login baru diminta saat checkout.
--}}

@php
    // Dari KatalogController@beranda: $banner, $kategori, $pengaturan, $terlaris (8, terjual 30 hari), $pesananBerjalan (null = tidak ada)
    $pelangganLogin = auth()->user()?->isPelanggan() ? auth()->user() : null;

    // Urutan kategori = urutan dibuat (Sembako paling depan), bukan abjad
    $kategoriUrut = collect($kategori)->sortBy('id');
    $infoToko = [
        ['ikon' => 'two_wheeler', 'label' => 'Ongkir', 'nilai' => 'Rp ' . number_format($pengaturan['tarif_ongkir_per_km'], 0, ',', '.') . '/km', 'ket' => 'Maks. ' . $pengaturan['jarak_maks_km'] . ' km dari toko'],
        $pengaturan['minimal_order'] > 0
            ? ['ikon' => 'shopping_bag', 'label' => 'Minimal antar', 'nilai' => 'Rp ' . number_format($pengaturan['minimal_order'], 0, ',', '.'), 'ket' => 'Ambil di toko tanpa minimal']
            : ['ikon' => 'shopping_bag', 'label' => 'Belanja antar', 'nilai' => 'Tanpa minimal', 'ket' => 'Belanja berapa pun bisa diantar'],
        ['ikon' => 'schedule', 'label' => 'Pesan sampai', 'nilai' => 'Pukul ' . str_replace(':', '.', $pengaturan['jam_pesan_terakhir']), 'ket' => 'Setiap hari'],
    ];
    $ikonKategori = collect($kategori)->pluck('ikon', 'id')->all();
    $namaStatus = ['menunggu_pembayaran' => 'Menunggu pembayaran', 'baru' => 'Pesanan diterima', 'disiapkan' => 'Pesanan dikemas', 'diantar' => 'Pesanan diantar', 'siap_diambil' => 'Siap diambil di toko'];
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

@section('title', 'Sumber Hemart — Belanja Grosir & Kebutuhan Harian di Subang')
@section('active_nav', 'beranda')

@section('content')
    <div class="flex flex-col gap-5 lg:gap-8">
        {{-- ================= Pesanan berjalan ================= --}}
        @if ($pesananBerjalan)
            <a href="{{ route('pelanggan.pesanan.detail', $pesananBerjalan['id']) }}" class="flex items-center gap-3 rounded-md bg-primary text-white px-4 py-3 shadow-card hover:bg-primary-dark transition-colors duration-state-change">
                <span class="material-symbols-outlined text-[28px]" aria-hidden="true">local_shipping</span>
                <span class="flex-1 min-w-0 flex flex-col">
                    <span class="text-label-lg">{{ $namaStatus[$pesananBerjalan['status']] ?? 'Pesanan berjalan' }}</span>
                    <span class="text-body-sm text-white/80 truncate">{{ $pesananBerjalan['no_faktur'] }} · {{ $rupiah($pesananBerjalan['total']) }}</span>
                </span>
                <span class="text-label-md inline-flex items-center gap-0.5 shrink-0">Lihat <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span></span>
            </a>
        @endif

        {{-- ================= Kategori: HP digeser ke samping, laptop satu baris ================= --}}
        <section aria-labelledby="judul-kategori" class="flex flex-col gap-3">
            <div class="hidden lg:flex items-end justify-between gap-2">
                <h2 id="judul-kategori" class="font-display text-headline-lg text-on-surface">Kategori</h2>
                <a href="{{ route('pelanggan.produk') }}" class="inline-flex items-center text-label-lg text-primary hover:underline">Semua Produk<span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_right</span></a>
            </div>
            <ul class="flex lg:grid lg:grid-cols-12 gap-x-2 gap-y-4 overflow-x-auto lg:overflow-visible -mx-4 px-4 lg:mx-0 lg:px-0 [scrollbar-width:none]">
                @foreach ($kategoriUrut as $k)
                    <li class="shrink-0 w-17 lg:w-auto">
                        <a href="{{ route('pelanggan.produk', ['kategori' => $k['id']]) }}" class="group flex flex-col items-center gap-2 text-center rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                            <span class="w-15 h-15 lg:w-18 lg:h-18 rounded-full bg-cream bg-radial from-cream from-30% to-accent/40 text-primary-dark flex items-center justify-center transition-transform duration-state-change group-hover:scale-105">
                                <span class="material-symbols-outlined text-[30px] lg:text-[36px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">{{ $k['ikon'] }}</span>
                            </span>
                            <span class="text-label-md text-on-surface leading-tight">{{ $k['nama'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- ================= Banner (N2) + info toko ================= --}}
        <div class="lg:order-first grid grid-cols-1 gap-4 lg:gap-6 {{ count($banner) > 0 ? 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' : '' }}">
            @if (count($banner) > 0)
                <section aria-label="Promo" class="relative min-w-0">
                    <div id="geser-banner" class="flex gap-3 overflow-x-auto snap-x snap-mandatory scroll-smooth [scrollbar-width:none]">
                        @foreach ($banner as $b)
                            @php $tag = $b['tautan'] ? 'a' : 'div'; @endphp
                            <{{ $tag }} @if ($b['tautan']) href="{{ $b['tautan'] }}" @endif class="banner-item snap-center shrink-0 w-full aspect-video rounded-lg overflow-hidden bg-primary-container">
                                <img src="{{ $b['url_gambar'] }}" alt="{{ $b['judul'] }}" width="1280" height="720" class="w-full h-full object-cover" @if (!$loop->first) loading="lazy" @endif>
                            </{{ $tag }}>
                        @endforeach
                    </div>
                    @if (count($banner) > 1)
                        {{-- Laptop: tombol panah (tanpa layar sentuh tidak bisa digeser) --}}
                        @foreach ([['-1', 'chevron_left', 'Banner sebelumnya', 'right-15'], ['1', 'chevron_right', 'Banner berikutnya', 'right-3']] as [$arah, $ikon, $teks, $posisi])
                            <button type="button" data-geser="{{ $arah }}" aria-label="{{ $teks }}" class="hidden lg:flex absolute bottom-3 {{ $posisi }} w-10 h-10 rounded-full bg-white text-primary-dark shadow-card items-center justify-center hover:bg-mint">
                                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $ikon }}</span>
                            </button>
                        @endforeach
                        <div class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5" aria-hidden="true">
                            @foreach ($banner as $b)
                                <span class="titik-banner h-2 rounded-full border border-primary-dark/30 transition-all duration-state-change {{ $loop->first ? 'w-5 bg-accent' : 'w-2 bg-white' }}"></span>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            <section aria-label="Info belanja" class="grid grid-cols-3 gap-2 lg:gap-4 {{ count($banner) > 0 ? 'lg:grid-cols-1' : '' }}">
                @foreach ($infoToko as $i)
                    <div class="bg-white rounded-md shadow-card px-1 py-3 sm:px-3 lg:px-5 flex flex-col lg:flex-row items-center gap-1.5 lg:gap-4 text-center lg:text-left">
                        <span class="w-9 h-9 lg:w-12 lg:h-12 rounded-full bg-mint text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px] lg:text-[26px]" aria-hidden="true">{{ $i['ikon'] }}</span>
                        </span>
                        <span class="flex flex-col">
                            <span class="text-body-sm text-on-surface-variant">{{ $i['label'] }}</span>
                            <span class="text-label-md lg:text-title-md text-primary-dark tabular-nums whitespace-nowrap">{{ $i['nilai'] }}</span>
                            <span class="hidden sm:block text-body-sm text-on-surface-variant">{{ $i['ket'] }}</span>
                        </span>
                    </div>
                @endforeach
            </section>
        </div>

        {{-- ================= Produk pilihan (terlaris 30 hari) ================= --}}
        <section aria-labelledby="judul-terlaris" class="flex flex-col gap-3">
            <div class="flex items-end justify-between gap-2">
                <h2 id="judul-terlaris" class="font-display text-headline-md lg:text-headline-lg text-on-surface">Produk Pilihan</h2>
                <a href="{{ route('pelanggan.produk', ['urut' => 'terlaris']) }}" class="py-2 -my-2 inline-flex items-center text-label-lg text-primary hover:underline">Lihat Semua<span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_right</span></a>
            </div>
            @if (count($terlaris) === 0)
                <p class="bg-white rounded-md shadow-card px-4 py-8 text-center text-body-md text-on-surface-variant">Produk belum tersedia.</p>
            @else
                <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 lg:gap-5">
                    @foreach ($terlaris as $p)
                        <li><x-pelanggan.kartu-produk :produk="$p" :ikon="$ikonKategori[$p['kategori_id']] ?? 'shopping_basket'" /></li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ================= Ajakan tukar minyak (K3) ================= --}}
        <a href="{{ route('pelanggan.tukar-minyak') }}" class="rounded-md bg-cream px-4 py-4 flex items-center gap-4 shadow-card hover:bg-primary-container transition-colors duration-state-change">
            <span class="w-12 h-12 rounded-full bg-accent text-on-accent flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]" aria-hidden="true">water_drop</span>
            </span>
            <span class="flex-1 min-w-0 flex flex-col">
                <span class="text-title-md text-primary-dark">Tukar minyak jelantah jadi poin</span>
                <span class="text-body-sm text-on-surface-variant">1 kg = {{ intdiv($pengaturan['tarif_minyak_per_kg'], $pengaturan['nilai_poin_rupiah']) }} poin. Poin bisa jadi potongan belanja atau uang tunai.</span>
            </span>
            @if ($pelangganLogin)
                <span class="flex flex-col items-end shrink-0">
                    <span class="text-label-sm text-on-surface-variant">Poinmu</span>
                    <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $pelangganLogin['saldo_poin'] }}</span>
                </span>
            @else
                <span class="material-symbols-outlined text-[22px] text-primary-dark shrink-0" aria-hidden="true">chevron_right</span>
            @endif
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        // Titik indikator banner mengikuti posisi geser
        (function () {
            const wadah = document.getElementById('geser-banner');
            const titik = document.querySelectorAll('.titik-banner');
            if (!wadah || titik.length < 2) return;
            const lebar = () => wadah.querySelector('.banner-item').offsetWidth + 12; // 12 = gap-3
            const posisi = () => Math.round(wadah.scrollLeft / lebar());
            wadah.addEventListener('scroll', function () {
                titik.forEach((t, n) => {
                    const ini = n === posisi();
                    t.classList.toggle('w-5', ini); t.classList.toggle('bg-accent', ini);
                    t.classList.toggle('w-2', !ini); t.classList.toggle('bg-white', !ini);
                });
            }, { passive: true });
            document.querySelectorAll('[data-geser]').forEach((b) => b.addEventListener('click', function () {
                const tujuan = (posisi() + Number(b.dataset.geser) + titik.length) % titik.length; // berputar
                wadah.scrollTo({ left: tujuan * lebar() });
            }));
        })();
    </script>
@endpush
