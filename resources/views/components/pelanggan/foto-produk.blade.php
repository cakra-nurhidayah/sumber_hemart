{{-- Foto kecil produk (keranjang, checkout). Tanpa foto → ikon kategori. Ukuran kotak lewat class. --}}
@props(['foto' => null, 'ikon' => 'shopping_basket'])

<span {{ $attributes->merge(['class' => 'relative rounded overflow-hidden flex items-center justify-center shrink-0 ' . ($foto ? 'bg-white border border-outline-variant' : 'bg-mint')]) }}>
    @if ($foto)
        <img src="{{ $foto }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-contain p-1">
    @else
        <span class="material-symbols-outlined text-[28px] text-primary/50" aria-hidden="true">{{ $ikon }}</span>
    @endif
</span>
