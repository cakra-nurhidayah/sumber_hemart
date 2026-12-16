<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sumber Hemart — Belanja Grosir & Kebutuhan Harian di Subang')</title>
    <meta name="description" content="Belanja sembako dan kebutuhan harian Sumber Hemart Subang. Antar ke rumah atau ambil di toko.">

    @include('layouts.partials.aset-head')

    @stack('styles')
</head>
{{--
    Layout pelanggan (mobile-first). Acuan: foto mitra "frontend user" (16 Des 2026) + token DESIGN.md.
    Kanvas putih khusus pelanggan (owner/kasir tetap mint).
    Section:
      - title, active_nav (beranda|kategori|keranjang|pesanan|tukar-minyak|akun)
      - header: 'utama' (default: logo + cari + nav bawah) atau 'sub' (HP: tombol kembali + judul, tanpa nav bawah;
        dipakai halaman yang punya bar aksi sendiri di bawah, mis. detail produk, keranjang, checkout)
      - judul_sub, kembali (URL tombol kembali di header sub)
    Layar lg+: header lengkap selalu tampil (baris logo menempel, baris menu ikut tergulir), nav bawah tidak dipakai.
--}}
<body class="bg-white text-on-surface font-body antialiased lg:min-h-dvh lg:flex lg:flex-col">
    @php
        $activeNav = trim($__env->yieldContent('active_nav', 'beranda'));
        $modeHeader = trim($__env->yieldContent('header', 'utama'));
        $judulSub = trim($__env->yieldContent('judul_sub', ''));
        $urlKembali = trim($__env->yieldContent('kembali', route('pelanggan.beranda')));

        // $pelangganLogin (null = tamu), $alamatUtama (teks, null = belum ada), $jumlahKeranjang, $toko dari View Composer layouts.pelanggan (AppServiceProvider)

        $semuaMenu = [
            'beranda' => ['label' => 'Beranda', 'icon' => 'home', 'href' => route('pelanggan.beranda')],
            'kategori' => ['label' => 'Kategori', 'icon' => 'grid_view', 'href' => route('pelanggan.produk')],
            'keranjang' => ['label' => 'Keranjang', 'icon' => 'shopping_cart', 'href' => route('pelanggan.keranjang')],
            'pesanan' => ['label' => 'Pesanan', 'icon' => 'receipt_long', 'href' => route('pelanggan.pesanan')],
            'tukar-minyak' => ['label' => 'Tukar Minyak', 'icon' => 'water_drop', 'href' => route('pelanggan.tukar-minyak')],
            'akun' => ['label' => 'Akun', 'icon' => 'person', 'href' => $pelangganLogin ? route('pelanggan.akun') : route('login')],
        ];
        // HP: Tukar Minyak dibuka dari kartu di Beranda dan Akun. Laptop: keranjang & akun sudah ada di baris logo.
        $menuHp = \Illuminate\Support\Arr::only($semuaMenu, ['beranda', 'kategori', 'keranjang', 'pesanan', 'akun']);
        $menuLaptop = \Illuminate\Support\Arr::only($semuaMenu, ['beranda', 'kategori', 'pesanan', 'tukar-minyak']);

        $urlAlamat = $pelangganLogin ? route('pelanggan.akun', $alamatUtama ? [] : ['tambah_alamat' => 1]) : route('login');
        $teksAlamat = $alamatUtama ?? ($pelangganLogin ? 'Tambah alamat pengantaran' : 'Masuk untuk atur alamat pengantaran');
        $inisial = $pelangganLogin ? collect(explode(' ', $pelangganLogin['nama']))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('') : '';
        $nilaiCari = (string) request('q', '');
    @endphp

    {{-- ================= Header =================
         `contents`: supaya baris di dalamnya menempel (sticky) terhadap halaman, bukan terhadap <header>. --}}
    <header class="contents print:hidden">
        @if ($modeHeader === 'utama')
            {{-- HP: logo + keranjang + alamat ikut tergulir, kotak cari menempel di atas --}}
            <div class="lg:hidden px-4 pt-3 flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('pelanggan.beranda') }}" class="shrink-0">
                        <img src="{{ asset('images/logo-sumber-hemart.png') }}" alt="Sumber Hemart" width="480" height="182" class="h-12 w-auto">
                    </a>
                    <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                        <span class="material-symbols-outlined text-[26px]" aria-hidden="true">shopping_cart</span>
                        @if ($jumlahKeranjang > 0)
                            <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                        @endif
                    </a>
                </div>
                @if ($activeNav === 'beranda')
                    <a href="{{ $urlAlamat }}" class="flex items-center gap-2 py-1 text-body-md text-on-surface">
                        <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">location_on</span>
                        <span class="flex-1 min-w-0 truncate">{{ $teksAlamat }}</span>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant" aria-hidden="true">chevron_right</span>
                    </a>
                @endif
            </div>
            <div class="lg:hidden sticky top-0 z-30 bg-white px-4 py-2">
                <form action="{{ route('pelanggan.produk') }}" method="GET" role="search" class="">
                    <label class="relative block">
                        <span class="sr-only">Cari produk</span>
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[22px] text-primary" aria-hidden="true">search</span>
                        <input type="search" name="q" value="{{ $nilaiCari }}" maxlength="100" placeholder="Cari kebutuhan harian" class="w-full rounded-full border border-transparent bg-mint pl-12 pr-4 py-3 text-body-md placeholder:text-on-surface-variant focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    </label>
                </form>
            </div>
        @else
            {{-- HP: header sub --}}
            <div class="lg:hidden sticky top-0 z-30 h-14 px-2 flex items-center gap-1 bg-white border-b border-outline-variant">
                <a href="{{ $urlKembali }}" class="p-2 rounded-full text-on-surface hover:bg-mint" aria-label="Kembali">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">arrow_back</span>
                </a>
                <h1 class="flex-1 min-w-0 truncate font-display text-headline-md text-on-surface">{{ $judulSub }}</h1>
                @if ($activeNav !== 'keranjang')
                    <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                        <span class="material-symbols-outlined text-[26px]" aria-hidden="true">shopping_cart</span>
                        @if ($jumlahKeranjang > 0)
                            <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                        @endif
                    </a>
                @endif
            </div>
        @endif

        {{-- lg+: baris logo, cari, keranjang, akun (menempel) --}}
        <div class="hidden lg:block sticky top-0 z-30 bg-white shadow-header">
            <div class="max-w-6xl mx-auto h-20 px-6 flex items-center gap-8">
                <a href="{{ route('pelanggan.beranda') }}" class="shrink-0">
                    <img src="{{ asset('images/logo-sumber-hemart.png') }}" alt="Sumber Hemart" width="480" height="182" class="h-14 w-auto">
                </a>
                <form action="{{ route('pelanggan.produk') }}" method="GET" role="search" class="flex-1">
                    <label class="relative block">
                        <span class="sr-only">Cari produk</span>
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[22px] text-primary" aria-hidden="true">search</span>
                        <input type="search" name="q" value="{{ $nilaiCari }}" maxlength="100" placeholder="Cari kebutuhan harian" class="w-full rounded-full border border-transparent bg-mint pl-12 pr-4 py-3 text-body-md placeholder:text-on-surface-variant focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    </label>
                </form>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                        <span class="material-symbols-outlined text-[26px]" aria-hidden="true">shopping_cart</span>
                        @if ($jumlahKeranjang > 0)
                            <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                        @endif
                    </a>
                    @if ($pelangganLogin)
                        <a href="{{ route('pelanggan.akun') }}" class="flex items-center gap-2 pl-1 pr-3 py-1 rounded-full hover:bg-mint {{ $activeNav === 'akun' ? 'bg-mint' : '' }}" @if ($activeNav === 'akun') aria-current="page" @endif>
                            <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center text-label-md">{{ $inisial }}</span>
                            <span class="text-label-lg text-on-surface max-w-32 truncate">{{ $pelangganLogin['nama'] }}</span>
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="px-5 py-2.5 rounded border border-primary text-primary text-label-lg hover:bg-mint transition-colors duration-state-change">Daftar</a>
                        <a href="{{ route('login') }}" class="px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Masuk</a>
                    @endif
                </div>
            </div>
        </div>

        {{-- lg+: baris menu + alamat --}}
        <div class="hidden lg:block bg-primary-dark text-white">
            <div class="max-w-6xl mx-auto h-12 px-6 flex items-center justify-between gap-6">
                <nav aria-label="Navigasi utama" class="h-full flex items-center gap-1 -ml-3">
                    @foreach ($menuLaptop as $kunci => $item)
                        @php $aktif = $activeNav === $kunci; @endphp
                        <a href="{{ $item['href'] }}" @if ($aktif) aria-current="page" @endif class="h-full px-3 inline-flex items-center gap-2 border-y-2 border-t-transparent text-label-lg transition-colors duration-state-change {{ $aktif ? 'border-b-accent text-accent' : 'border-b-transparent text-white hover:text-accent' }}">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $item['icon'] }}</span>{{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
                <a href="{{ $urlAlamat }}" class="min-w-0 inline-flex items-center gap-1.5 text-body-md text-white hover:text-accent">
                    <span class="material-symbols-outlined text-[20px] text-accent shrink-0" aria-hidden="true">location_on</span>
                    <span class="truncate max-w-sm">{{ $teksAlamat }}</span>
                </a>
            </div>
        </div>
    </header>

    {{-- ================= Konten ================= --}}
    {{-- Kartu putih di atas kanvas putih diberi garis tepi tipis supaya tetap terbaca sebagai kartu --}}
    <main class="w-full max-w-6xl mx-auto lg:flex-1 px-4 lg:px-6 pt-4 lg:pt-8 [&_.bg-white.shadow-card]:border [&_.bg-white.shadow-card]:border-outline-variant {{ $modeHeader === 'utama' ? 'pb-24' : 'pb-32' }} lg:pb-12">
        @yield('content')
    </main>

    {{-- ================= Footer (lg+) ================= --}}
    <footer class="hidden lg:block border-t-4 border-accent bg-primary-dark text-white print:hidden">
        <div class="max-w-6xl mx-auto px-6 py-10 grid grid-cols-[1.5fr_1fr_1fr] gap-10 text-body-md">
            <div class="flex flex-col items-start gap-3">
                <span class="rounded-md bg-white px-4 py-3"><img src="{{ asset('images/logo-sumber-hemart.png') }}" alt="{{ $toko['nama_toko'] }}" width="480" height="182" loading="lazy" class="h-12 w-auto"></span>
                <p class="font-display text-title-md">Belanja mudah, hidup lebih hemat</p>
                @if ($toko['alamat_toko'])
                    <p>{{ $toko['alamat_toko'] }}</p>
                @endif
            </div>
            <div class="flex flex-col gap-2">
                <p class="text-label-lg text-accent">Jam pesan online</p>
                <p>Pesanan terakhir pukul {{ str_replace(':', '.', $toko['jam_pesan_terakhir']) }}</p>
                <p>Toko tutup pukul {{ str_replace(':', '.', $toko['jam_tutup']) }}</p>
            </div>
            <div class="flex flex-col gap-2">
                <p class="text-label-lg text-accent">Butuh bantuan?</p>
                @if ($toko['wa_toko'])
                    <a href="https://wa.me/62{{ ltrim(preg_replace('/\D/', '', $toko['wa_toko']), '0') }}" target="_blank" rel="noopener" class="hover:text-accent hover:underline">WhatsApp {{ $toko['wa_toko'] }}</a>
                @else
                    <p>Datang langsung ke toko.</p>
                @endif
            </div>
        </div>
    </footer>

    {{-- ================= Nav bawah (HP, header utama saja) ================= --}}
    @if ($modeHeader === 'utama')
        <nav aria-label="Navigasi utama" class="lg:hidden fixed bottom-0 inset-x-0 z-30 h-16 bg-white border-t border-outline-variant shadow-nav print:hidden">
            <ul class="h-full grid grid-cols-5 items-center px-1">
                @foreach ($menuHp as $kunci => $item)
                    @php $aktif = $activeNav === $kunci; @endphp
                    <li>
                        <a href="{{ $item['href'] }}" @if ($aktif) aria-current="page" @endif class="flex flex-col items-center justify-center gap-0.5 py-1 transition-colors duration-state-change {{ $aktif ? 'text-primary' : 'text-on-surface-variant hover:text-primary' }}">
                            <span class="relative inline-flex">
                                <span class="material-symbols-outlined text-[24px]" @if ($aktif) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">{{ $item['icon'] }}</span>
                                @if ($kunci === 'keranjang' && $jumlahKeranjang > 0)
                                    <x-owner.status-badge variant="accent" size="xs" class="absolute -top-1.5 -right-2" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                                @endif
                            </span>
                            <span class="text-label-sm font-semibold whitespace-nowrap">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    {{-- Notifikasi singkat (mis. "Ditambahkan ke keranjang"). Panggil: window.tampilToast('teks') --}}
    <div id="toast" role="status" aria-live="polite" class="hidden fixed left-1/2 -translate-x-1/2 bottom-24 lg:bottom-8 z-50 max-w-[90vw] px-4 py-2.5 rounded-full bg-primary-dark text-white text-label-lg shadow-header"></div>

    <script>
        window.tampilToast = function (teks) {
            const t = document.getElementById('toast');
            t.textContent = teks;
            t.classList.remove('hidden');
            clearTimeout(window.__toast);
            window.__toast = setTimeout(() => t.classList.add('hidden'), 2500);
        };
        @php $pesanFlash = session('status') ?? $errors->first(); @endphp
        @if ($pesanFlash)
            document.addEventListener('DOMContentLoaded', () => window.tampilToast(@json($pesanFlash)));
        @endif
    </script>

    @stack('scripts')
</body>
</html>
