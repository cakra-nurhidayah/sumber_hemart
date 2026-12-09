{{--
    Kartu produk pelanggan (beranda, katalog). Seluruh kartu adalah tautan ke detail produk,
    karena pelanggan wajib memilih ukuran + satuan dulu (F2).
    Props: produk (id, nama, brand, kategori_id, foto, varian[ukuran, stok, stok_minimum, satuan[harga, utama, nama]]),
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
@endphp

<a href="{{ route('pelanggan.produk.detail', $produk['id']) }}" {{ $attributes->merge(['class' => 'group h-full bg-white rounded-md shadow-card overflow-hidden flex flex-col transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary']) }}>
    <span class="relative aspect-square bg-mint flex items-center justify-center {{ $habis ? 'opacity-60' : '' }}">
        @if ($produk['foto'])
            <img src="{{ $produk['foto'] }}" alt="" loading="lazy" class="w-full h-full object-cover">
        @else
            <span class="material-symbols-outlined text-[56px] text-primary/40" aria-hidden="true">{{ $ikon }}</span>
        @endif
        @if ($habis)
            <x-owner.status-badge variant="danger" class="absolute top-2 left-2">Stok habis</x-owner.status-badge>
        @elseif ($menipis)
            <x-owner.status-badge variant="accent" class="absolute top-2 left-2">Sisa sedikit</x-owner.status-badge>
        @endif
    </span>
    <span class="flex-1 p-3 flex flex-col gap-1">
        <span class="text-label-sm text-on-surface-variant uppercase tracking-wide">{{ $produk['brand'] }}</span>
        <span class="text-title-md text-on-surface leading-snug line-clamp-2">{{ $produk['nama'] }}</span>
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
    </span>
</a>
