@props([
    'variant' => 'mint',
    'size' => 'sm',
])

@php
    $variantClasses = [
        'accent' => 'bg-accent text-on-accent',
        'cream' => 'bg-cream text-primary-dark',
        'primary' => 'bg-primary-container text-on-primary-container',
        'primary-solid' => 'bg-primary text-white',
        'mint' => 'bg-mint text-primary-dark',
        'danger' => 'bg-danger text-white',
    ][$variant] ?? 'bg-mint text-primary-dark';

    $sizeClasses = [
        'xs' => 'min-w-4 h-4 px-1 text-label-sm',
        'sm' => 'px-2 py-0.5 text-label-sm',
        'md' => 'px-2.5 py-1 text-label-md',
    ][$size] ?? 'px-2 py-0.5 text-label-sm';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full font-semibold tabular-nums whitespace-nowrap shrink-0 {$variantClasses} {$sizeClasses}"]) }}>
    {{ $slot }}
</span>
