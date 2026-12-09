@extends('layouts.pelanggan')

{{--
    Beranda pelanggan (F1, N2). Tidak ada layar Stitch: dirakit dari DESIGN.md.
    Urutan: banner (hanya kalau ada yang tayang) → pesanan berjalan (kalau login & ada) → info toko → kategori → produk terlaris → ajakan tukar minyak.
    Tamu boleh melihat semua isi beranda; login baru diminta saat checkout.
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    // DUMMY: nanti diganti dari controller
    $banner = $banner ?? $dummy['banner'];                 // Banner::tayang()->get()
    $kategori = $kategori ?? $dummy['kategori'];
    $pengaturan = $pengaturan ?? $dummy['pengaturan'];
    // Produk terlaris: SUM(penjualan_detail.jumlah_stok) 30 hari, gabungan kasir + online, limit 8
    $terlaris = $terlaris ?? collect($dummy['produk'])->sortByDesc('terjual')->take(8)->values()->all();
    // Pesanan berjalan milik pelanggan login (status selain selesai/dibatalkan), paling baru
    $pesananBerjalan = $pesananBerjalan ?? (request()->boolean('tamu') ? null : ['id' => 1050, 'no_faktur' => 'SH-20261209-0050', 'status' => 'disiapkan', 'total' => 59000]);
    $pelangganLogin = request()->boolean('tamu') ? null : $dummy['pelanggan'];

    $ikonKategori = collect($kategori)->pluck('ikon', 'id')->all();
    $namaStatus = ['menunggu_pembayaran' => 'Menunggu pembayaran', 'baru' => 'Pesanan diterima', 'disiapkan' => 'Sedang disiapkan', 'diantar' => 'Sedang diantar', 'siap_diambil' => 'Siap diambil di toko'];
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

@section('title', 'Sumber Hemart — Belanja Grosir & Kebutuhan Harian di Subang')
@section('active_nav', 'beranda')

@section('content')
    <div class="flex flex-col gap-6">
        {{-- ================= Banner (N2) ================= --}}
        @if (count($banner) > 0)
            <section aria-label="Promo" class="relative">
                <div id="geser-banner" class="flex gap-3 overflow-x-auto snap-x snap-mandatory scroll-smooth -mx-4 px-4 lg:mx-0 lg:px-0 [scrollbar-width:none]">
                    @foreach ($banner as $b)
                        @php $tag = $b['tautan'] ? 'a' : 'div'; @endphp
                        <{{ $tag }} @if ($b['tautan']) href="{{ $b['tautan'] }}" @endif class="banner-item snap-center shrink-0 w-[88%] sm:w-[70%] lg:w-full aspect-[3/1] rounded-md overflow-hidden bg-primary-container shadow-card">
                            <img src="{{ $b['url_gambar'] }}" alt="{{ $b['judul'] }}" class="w-full h-full object-cover" @if (!$loop->first) loading="lazy" @endif>
                        </{{ $tag }}>
                    @endforeach
                </div>
                @if (count($banner) > 1)
                    <div class="mt-2 flex justify-center gap-1.5" aria-hidden="true">
                        @foreach ($banner as $b)
                            <span class="titik-banner w-2 h-2 rounded-full {{ $loop->first ? 'bg-primary' : 'bg-outline' }} transition-colors duration-state-change"></span>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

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

        {{-- ================= Info toko ================= --}}
        <section aria-label="Info belanja" class="grid grid-cols-3 gap-2">
            <div class="bg-white rounded-md shadow-card px-3 py-2.5 flex flex-col items-center sm:flex-row sm:items-center gap-1 sm:gap-2 text-center sm:text-left">
                <span class="material-symbols-outlined text-[22px] text-primary" aria-hidden="true">two_wheeler</span>
                <span class="flex flex-col">
                    <span class="text-label-md text-primary-dark">Ongkir {{ $rupiah($pengaturan['tarif_ongkir_per_km']) }}/km</span>
                    <span class="text-body-sm text-on-surface-variant">maks. {{ $pengaturan['jarak_maks_km'] }} km</span>
                </span>
            </div>
            <div class="bg-white rounded-md shadow-card px-3 py-2.5 flex flex-col items-center sm:flex-row sm:items-center gap-1 sm:gap-2 text-center sm:text-left">
                <span class="material-symbols-outlined text-[22px] text-primary" aria-hidden="true">shopping_bag</span>
                <span class="flex flex-col">
                    <span class="text-label-md text-primary-dark">Min. {{ $rupiah($pengaturan['minimal_order']) }}</span>
                    <span class="text-body-sm text-on-surface-variant">untuk diantar</span>
                </span>
            </div>
            <div class="bg-white rounded-md shadow-card px-3 py-2.5 flex flex-col items-center sm:flex-row sm:items-center gap-1 sm:gap-2 text-center sm:text-left">
                <span class="material-symbols-outlined text-[22px] text-primary" aria-hidden="true">schedule</span>
                <span class="flex flex-col">
                    <span class="text-label-md text-primary-dark">Pesan s.d. {{ str_replace(':', '.', $pengaturan['jam_pesan_terakhir']) }}</span>
                    <span class="text-body-sm text-on-surface-variant">setiap hari</span>
                </span>
            </div>
        </section>

        {{-- ================= Kategori ================= --}}
        <section aria-labelledby="judul-kategori" class="flex flex-col gap-3">
            <h2 id="judul-kategori" class="font-display text-headline-md text-primary-dark">Kategori</h2>
            <ul class="grid grid-cols-4 lg:grid-cols-5 gap-2">
                @foreach ($kategori as $k)
                    <li>
                        <a href="{{ route('pelanggan.produk', ['kategori' => $k['id']]) }}" class="h-full bg-white rounded-md shadow-card px-1 py-3 flex flex-col items-center gap-1.5 text-center hover:bg-primary-container transition-colors duration-state-change">
                            <span class="w-11 h-11 rounded-full bg-mint text-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $k['ikon'] }}</span>
                            </span>
                            <span class="text-label-md text-on-surface leading-tight">{{ $k['nama'] }}</span>
                        </a>
                    </li>
                @endforeach
                <li class="hidden lg:block">
                    <a href="{{ route('pelanggan.produk') }}" class="h-full bg-white rounded-md shadow-card px-1 py-3 flex flex-col items-center gap-1.5 text-center hover:bg-primary-container transition-colors duration-state-change">
                        <span class="w-11 h-11 rounded-full bg-mint text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">apps</span>
                        </span>
                        <span class="text-label-md text-on-surface leading-tight">Semua Produk</span>
                    </a>
                </li>
            </ul>
        </section>

        {{-- ================= Produk terlaris ================= --}}
        <section aria-labelledby="judul-terlaris" class="flex flex-col gap-3">
            <div class="flex items-end justify-between gap-2">
                <h2 id="judul-terlaris" class="font-display text-headline-md text-primary-dark">Paling Laris</h2>
                <a href="{{ route('pelanggan.produk', ['urut' => 'terlaris']) }}" class="text-label-lg text-primary hover:underline">Lihat semua</a>
            </div>
            @if (count($terlaris) === 0)
                <p class="bg-white rounded-md shadow-card px-4 py-8 text-center text-body-md text-on-surface-variant">Produk belum tersedia.</p>
            @else
                <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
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
            wadah.addEventListener('scroll', function () {
                const item = wadah.querySelector('.banner-item');
                const i = Math.round(wadah.scrollLeft / (item.offsetWidth + 12));
                titik.forEach((t, n) => { t.classList.toggle('bg-primary', n === i); t.classList.toggle('bg-outline', n !== i); });
            }, { passive: true });
        })();
    </script>
@endpush
