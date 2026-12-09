@props([
    'title',
    'value',
    'icon' => 'analytics',
    'iconColor' => 'text-primary',
    'href' => null,
])

@php
    $cardClasses = 'h-full bg-white text-on-surface rounded-md p-4 shadow-card flex flex-col justify-between gap-2';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cardClasses . ' transition-transform duration-state-change ease-state-change hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary']) }}>
        <header class="flex items-start lg:items-center justify-between gap-1 lg:gap-2">
            <h2 class="text-body-sm font-normal text-on-surface-variant">{{ $title }}</h2>
            <span class="material-symbols-outlined text-[20px] {{ $iconColor }} shrink-0" aria-hidden="true">{{ $icon }}</span>
        </header>
        <div class="flex items-baseline justify-between gap-1">
            <p class="font-display text-headline-md font-bold text-primary-dark tabular-nums">{{ $value }}</p>
            @if (trim($slot) !== '')
                {{ $slot }}
            @endif
        </div>
    </a>
@else
    <article {{ $attributes->merge(['class' => $cardClasses]) }}>
        <header class="flex items-start lg:items-center justify-between gap-1 lg:gap-2">
            <h2 class="text-body-sm font-normal text-on-surface-variant">{{ $title }}</h2>
            <span class="material-symbols-outlined text-[20px] {{ $iconColor }} shrink-0" aria-hidden="true">{{ $icon }}</span>
        </header>
        <div class="flex items-baseline justify-between gap-1">
            <p class="font-display text-headline-md font-bold text-primary-dark tabular-nums">{{ $value }}</p>
            @if (trim($slot) !== '')
                {{ $slot }}
            @endif
        </div>
    </article>
@endif
