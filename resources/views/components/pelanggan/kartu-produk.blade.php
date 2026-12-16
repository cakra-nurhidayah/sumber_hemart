{{--
    Kartu produk pelanggan (beranda, katalog). Nama produk = tautan ke detail yang menutupi seluruh kartu.
    Tombol: satu ukuran + satu satuan → langsung masuk keranjang; selain itu → detail produk untuk memilih dulu (F2).
    Props: produk (id, nama, brand, kategori_id, foto, varian[ukuran, stok, stok_minimum, satuan[id, isi, harga, utama, nama]]),
           ikon (ikon kategori untuk pengganti foto).
--}}
@props(['produk', 'ikon' => 'shopping_basket'])

@php
    $varianAda = array_filter($produk['varian'], fn ($v) => $v['stok'] > 0);
    $habis = count($varianAda) === 0;
    // Harga termurah dari satuan utama varian yang masih ada stok (atau semua varian kalau habis)
    $sumber = $habis ? $produk['varian'] : $varianAda;
    $termurah = collect($sumber)->map(function ($v) {
        $s = collect($v['satuan'])->firstWhere('utama', true) ?? $v['satuan'][0];
        return ['harga' => $s['harga'], 'satuan' => $s['nama']];
    })->sortBy('harga')->first();
    $lebihDariSatu = count($produk['varian']) > 1;
    $menipis = !$habis && collect($varianAda)->every(fn ($v) => $v['stok'] <= $v['stok_minimum']);

    $varianTunggal = $lebihDariSatu ? null : $produk['varian'][0];
    $satuanTunggal = $varianTunggal && count($varianTunggal['satuan']) === 1 ? $varianTunggal['satuan'][0] : null;
    $bisaLangsung = $satuanTunggal && $varianTunggal['stok'] >= $satuanTunggal['isi'];
    $urlDetail = route('pelanggan.produk.detail', $produk['id']);
    $tombol = 'relative z-10 w-full inline-flex items-center justify-center gap-1 px-2 py-2 rounded border text-label-lg transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2';
@endphp

<article {{ $attributes->merge(['class' => 'group relative h-full bg-white rounded-md shadow-card overflow-hidden flex flex-col transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 has-[h3_a:focus-visible]:ring-2 has-[h3_a:focus-visible]:ring-primary']) }}>
    <div class="relative aspect-square flex items-center justify-center {{ $produk['foto'] ? 'bg-white' : 'bg-mint' }} {{ $habis ? 'opacity-60' : '' }}">
        @if ($produk['foto'])
            <img src="{{ $produk['foto'] }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-contain p-3">
        @else
            <span class="material-symbols-outlined text-[56px] text-primary/40" aria-hidden="true">{{ $ikon }}</span>
        @endif
        @if ($habis)
            <x-owner.status-badge variant="danger" class="absolute top-2 left-2">Stok habis</x-owner.status-badge>
        @elseif ($menipis)
            <x-owner.status-badge variant="accent" class="absolute top-2 left-2">Sisa sedikit</x-owner.status-badge>
        @endif
    </div>
    <div class="flex-1 p-3 flex flex-col gap-1">
        <span class="text-label-sm text-on-surface-variant uppercase tracking-wide">{{ $produk['brand'] }}</span>
        <h3 class="text-title-md text-on-surface leading-snug line-clamp-2">
            <a href="{{ $urlDetail }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $produk['nama'] }}</a>
        </h3>
        {{-- Ukuran selalu tampil jelas (aturan desain) --}}
        <span class="flex flex-wrap gap-1">
            @foreach ($produk['varian'] as $v)
                <span class="px-1.5 py-0.5 rounded-sm border text-label-sm {{ $v['stok'] > 0 ? 'border-primary/30 text-primary-dark' : 'border-outline-variant text-on-surface-variant line-through' }}">{{ $v['ukuran'] }}</span>
            @endforeach
        </span>
        <span class="mt-auto pt-1 flex items-baseline gap-1 flex-wrap">
            @if ($lebihDariSatu)
                <span class="text-body-sm text-on-surface-variant">mulai</span>
            @endif
            <span class="font-display text-headline-md text-primary-dark tabular-nums">Rp {{ number_format($termurah['harga'], 0, ',', '.') }}</span>
            <span class="text-body-sm text-on-surface-variant">/ {{ $termurah['satuan'] }}</span>
        </span>

        <div class="pt-2">
            @if ($habis)
                <span class="{{ $tombol }} border-transparent bg-mint text-on-surface-variant">Stok Habis</span>
            @elseif ($bisaLangsung)
                <form method="POST" action="{{ route('pelanggan.keranjang.store') }}" class="form-cepat">
                    @csrf
                    <input type="hidden" name="satuan_id" value="{{ $satuanTunggal['id'] }}">
                    <input type="hidden" name="jumlah" value="1">
                    <button type="submit" class="{{ $tombol }} border-primary bg-primary text-white hover:bg-primary-dark disabled:opacity-60" aria-label="Tambah {{ $produk['nama'] }} {{ $varianTunggal['ukuran'] }} ke keranjang">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>Keranjang
                    </button>
                </form>
            @else
                <a href="{{ $urlDetail }}" class="{{ $tombol }} border-primary bg-white text-primary hover:bg-mint" aria-label="{{ $lebihDariSatu ? 'Pilih ukuran' : 'Pilih satuan' }} {{ $produk['nama'] }}">
                    {{ $lebihDariSatu ? 'Pilih Ukuran' : 'Pilih Satuan' }}
                </a>
            @endif
        </div>
    </div>
</article>

@once
    @push('scripts')
        <script>
            // + Keranjang memuat ulang halaman: cegah klik ganda dan kembalikan posisi gulir
            (function () {
                const KUNCI = 'gulir-keranjang';
                document.querySelectorAll('.form-cepat').forEach((f) => f.addEventListener('submit', function () {
                    f.querySelector('button').disabled = true;
                    sessionStorage.setItem(KUNCI, JSON.stringify({ url: location.href, y: window.scrollY }));
                }));
                const simpan = JSON.parse(sessionStorage.getItem(KUNCI) || 'null');
                sessionStorage.removeItem(KUNCI);
                if (simpan && simpan.url === location.href) window.scrollTo(0, simpan.y);
                // Kembali lewat tombol Back (bfcache): tombol aktif lagi
                window.addEventListener('pageshow', (e) => { if (e.persisted) document.querySelectorAll('.form-cepat button').forEach((b) => { b.disabled = false; }); });
            })();
        </script>
    @endpush
@endonce
