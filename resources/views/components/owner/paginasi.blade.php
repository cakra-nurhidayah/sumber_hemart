{{--
    Footer paginasi owner (desain dari Kelola Produk). Dipakai semua daftar yang dipaginasi.
    $paginator = LengthAwarePaginator (sudah withQueryString()); $satuan = kata benda di teks ringkasan.
--}}
@props(['paginator', 'satuan' => 'data', 'label' => 'Navigasi halaman'])

@php
    $sekarang = $paginator->currentPage();
    $akhir = $paginator->lastPage();
    // Halaman yang ditampilkan: 1, 2 di sekitar halaman aktif, dan halaman terakhir; sisanya "..."
    $halaman = collect([1, $sekarang - 1, $sekarang, $sekarang + 1, $akhir])
        ->filter(fn ($h) => $h >= 1 && $h <= $akhir)->unique()->sort()->values();
    $angka = 'inline-flex items-center justify-center min-w-9 h-9 px-2 rounded text-label-md tabular-nums';
@endphp

<footer {{ $attributes->merge(['class' => 'border-t border-outline-variant px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3']) }}>
    <span class="text-body-sm text-on-surface-variant tabular-nums">
        @if ($paginator->total() > 0)
            Menampilkan {{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }} dari {{ number_format($paginator->total(), 0, ',', '.') }} {{ $satuan }}
        @else
            Belum ada {{ $satuan }}
        @endif
    </span>
    @if ($akhir > 1)
        <nav aria-label="{{ $label }}" class="flex items-center gap-1 flex-wrap">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center h-9 px-2.5 rounded border border-outline-variant bg-mint text-on-surface-variant text-label-md font-semibold cursor-not-allowed">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center h-9 px-2.5 rounded border border-outline-variant text-primary text-label-md font-semibold hover:bg-cream">Sebelumnya</a>
            @endif

            @foreach ($halaman as $i => $h)
                @if ($i > 0 && $h - $halaman[$i - 1] > 1)
                    <span class="px-1 text-body-sm text-on-surface-variant">...</span>
                @endif
                @if ($h === $sekarang)
                    <span aria-current="page" class="{{ $angka }} bg-primary text-white">{{ $h }}</span>
                @else
                    <a href="{{ $paginator->url($h) }}" class="{{ $angka }} border border-outline-variant text-on-surface hover:bg-cream">{{ $h }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center h-9 px-2.5 rounded border border-outline-variant text-primary text-label-md font-semibold hover:bg-cream">Berikutnya</a>
            @else
                <span class="inline-flex items-center h-9 px-2.5 rounded border border-outline-variant bg-mint text-on-surface-variant text-label-md font-semibold cursor-not-allowed">Berikutnya</span>
            @endif
        </nav>
    @endif
</footer>
