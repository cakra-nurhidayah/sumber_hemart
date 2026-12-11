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
    Layout pelanggan (mobile-first). Tidak ada layar Stitch: dirakit dari DESIGN.md + pola owner/kasir.
    Section:
      - title, active_nav (beranda|pesanan|tukar-minyak|akun)
      - header: 'utama' (default: logo + cari + nav bawah) atau 'sub' (HP: tombol kembali + judul, tanpa nav bawah;
        dipakai halaman yang punya bar aksi sendiri di bawah, mis. detail produk, keranjang, checkout)
      - judul_sub, kembali (URL tombol kembali di header sub)
    Layar lg+: header lengkap selalu tampil, nav bawah tidak dipakai.
--}}
<body class="bg-mint text-on-surface font-body antialiased">
    @php
        $activeNav = trim($__env->yieldContent('active_nav', 'beranda'));
        $modeHeader = trim($__env->yieldContent('header', 'utama'));
        $judulSub = trim($__env->yieldContent('judul_sub', ''));
        $urlKembali = trim($__env->yieldContent('kembali', route('pelanggan.beranda')));

        // $pelangganLogin (null = tamu), $jumlahKeranjang, $toko dari View Composer layouts.pelanggan (AppServiceProvider)

        $menu = [
            ['key' => 'beranda', 'label' => 'Beranda', 'icon' => 'home', 'href' => route('pelanggan.beranda')],
            ['key' => 'pesanan', 'label' => 'Pesanan', 'icon' => 'receipt_long', 'href' => route('pelanggan.pesanan')],
            ['key' => 'tukar-minyak', 'label' => 'Tukar Minyak', 'icon' => 'water_drop', 'href' => route('pelanggan.tukar-minyak')],
            ['key' => 'akun', 'label' => 'Akun', 'icon' => 'person', 'href' => $pelangganLogin ? route('pelanggan.akun') : route('login')],
        ];
        $inisial = $pelangganLogin ? collect(explode(' ', $pelangganLogin['nama']))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('') : '';
        $nilaiCari = (string) request('q', '');
    @endphp

    {{-- ================= Header ================= --}}
    <header class="sticky top-0 z-30 bg-white shadow-header print:hidden">
        {{-- HP: header utama --}}
        @if ($modeHeader === 'utama')
            <div class="lg:hidden px-4 pt-3 pb-3 flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('pelanggan.beranda') }}" class="flex items-center gap-2">
                        <span class="w-9 h-9 rounded bg-accent text-on-accent flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
                        </span>
                        <span class="font-display text-headline-md text-primary-dark">Sumber Hemart</span>
                    </a>
                    <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                        <span class="material-symbols-outlined text-[26px]" aria-hidden="true">shopping_cart</span>
                        @if ($jumlahKeranjang > 0)
                            <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                        @endif
                    </a>
                </div>
                <form action="{{ route('pelanggan.produk') }}" method="GET" role="search">
                    <label class="relative block">
                        <span class="sr-only">Cari produk</span>
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant" aria-hidden="true">search</span>
                        <input type="search" name="q" value="{{ $nilaiCari }}" maxlength="100" placeholder="Cari beras, minyak, mi instan…" class="w-full rounded-full border border-outline bg-mint pl-10 pr-4 py-2.5 text-body-md placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    </label>
                </form>
            </div>
        @else
            {{-- HP: header sub --}}
            <div class="lg:hidden h-14 px-2 flex items-center gap-1">
                <a href="{{ $urlKembali }}" class="p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Kembali">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">arrow_back</span>
                </a>
                <h1 class="flex-1 min-w-0 truncate font-display text-headline-md text-primary-dark">{{ $judulSub }}</h1>
                <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">shopping_cart</span>
                    @if ($jumlahKeranjang > 0)
                        <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                    @endif
                </a>
            </div>
        @endif

        {{-- lg+: header lengkap --}}
        <div class="hidden lg:flex max-w-6xl mx-auto h-16 px-6 items-center gap-6">
            <a href="{{ route('pelanggan.beranda') }}" class="flex items-center gap-2 shrink-0">
                <span class="w-10 h-10 rounded-md bg-accent text-on-accent flex items-center justify-center">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">storefront</span>
                </span>
                <span class="font-display text-headline-lg text-primary-dark">Sumber Hemart</span>
            </a>
            <form action="{{ route('pelanggan.produk') }}" method="GET" role="search" class="flex-1 max-w-xl">
                <label class="relative block">
                    <span class="sr-only">Cari produk</span>
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant" aria-hidden="true">search</span>
                    <input type="search" name="q" value="{{ $nilaiCari }}" maxlength="100" placeholder="Cari beras, minyak, mi instan…" class="w-full rounded-full border border-outline bg-mint pl-10 pr-4 py-2 text-body-md placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </label>
            </form>
            <nav aria-label="Navigasi utama" class="flex items-center gap-1">
                @foreach (array_slice($menu, 0, 3) as $item)
                    @php $aktif = $activeNav === $item['key']; @endphp
                    <a href="{{ $item['href'] }}" @if ($aktif) aria-current="page" @endif class="px-3 py-2 rounded text-label-lg transition-colors duration-state-change {{ $aktif ? 'bg-mint text-primary-dark' : 'text-on-surface-variant hover:text-primary-dark hover:bg-mint' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('pelanggan.keranjang') }}" class="relative p-2 rounded-full text-primary-dark hover:bg-mint" aria-label="Keranjang ({{ $jumlahKeranjang }} barang)">
                    <span class="material-symbols-outlined text-[26px]" aria-hidden="true">shopping_cart</span>
                    @if ($jumlahKeranjang > 0)
                        <x-owner.status-badge variant="accent" size="xs" class="absolute top-0.5 right-0.5" data-badge-keranjang>{{ $jumlahKeranjang }}</x-owner.status-badge>
                    @endif
                </a>
                @if ($pelangganLogin)
                    <a href="{{ route('pelanggan.akun') }}" class="flex items-center gap-2 pl-1 pr-3 py-1 rounded-full hover:bg-mint {{ $activeNav === 'akun' ? 'bg-mint' : '' }}" @if ($activeNav === 'akun') aria-current="page" @endif>
                        <span class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center text-label-md">{{ $inisial }}</span>
                        <span class="text-label-lg text-on-surface max-w-32 truncate">{{ $pelangganLogin['nama'] }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Masuk</a>
                @endif
            </div>
        </div>
    </header>

    {{-- ================= Konten ================= --}}
    <main class="max-w-6xl mx-auto px-4 lg:px-6 pt-4 lg:pt-6 {{ $modeHeader === 'utama' ? 'pb-24' : 'pb-32' }} lg:pb-12">
        @yield('content')
    </main>

    {{-- ================= Footer (lg+) ================= --}}
    <footer class="hidden lg:block border-t border-outline-variant bg-white print:hidden">
        <div class="max-w-6xl mx-auto px-6 py-6 grid grid-cols-3 gap-6 text-body-sm text-on-surface-variant">
            <div class="flex flex-col gap-1">
                <p class="font-display text-title-md text-primary-dark">{{ $toko['nama_toko'] }}</p>
                <p>{{ $toko['alamat_toko'] }}</p>
            </div>
            <div class="flex flex-col gap-1">
                <p class="text-label-md text-primary-dark">Jam pesan online</p>
                <p>Pesanan terakhir pukul {{ str_replace(':', '.', $toko['jam_pesan_terakhir']) }} · toko tutup {{ str_replace(':', '.', $toko['jam_tutup']) }}</p>
            </div>
            <div class="flex flex-col gap-1">
                <p class="text-label-md text-primary-dark">Butuh bantuan?</p>
                @if ($toko['wa_toko'])
                    <a href="https://wa.me/62{{ ltrim(preg_replace('/\D/', '', $toko['wa_toko']), '0') }}" target="_blank" rel="noopener" class="text-primary hover:underline">WhatsApp {{ $toko['wa_toko'] }}</a>
                @else
                    <p>Datang langsung ke toko.</p>
                @endif
            </div>
        </div>
    </footer>

    {{-- ================= Nav bawah (HP, header utama saja) ================= --}}
    @if ($modeHeader === 'utama')
        <nav aria-label="Navigasi utama" class="lg:hidden fixed bottom-0 inset-x-0 z-30 h-16 bg-white border-t border-outline-variant shadow-nav print:hidden">
            <ul class="h-full grid grid-cols-4 items-center px-1">
                @foreach ($menu as $item)
                    @php $aktif = $activeNav === $item['key']; @endphp
                    <li>
                        <a href="{{ $item['href'] }}" @if ($aktif) aria-current="page" @endif class="flex flex-col items-center justify-center gap-0.5 py-1 transition-colors duration-state-change {{ $aktif ? 'text-primary' : 'text-on-surface-variant hover:text-primary' }}">
                            <span class="material-symbols-outlined text-[22px]" @if ($aktif) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">{{ $item['icon'] }}</span>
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
