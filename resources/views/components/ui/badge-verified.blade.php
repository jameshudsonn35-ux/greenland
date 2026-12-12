@props([
    'size' => 'sm',
    'tooltip' => null,
])

@php
    $sizeClasses = [
        'xs' => 'size-4',
        'sm' => 'size-5',
        'md' => 'size-6',
    ];
    $iconClasses = [
        'xs' => 'size-2.5',
        'sm' => 'size-3',
        'md' => 'size-3.5',
    ];
    $badgeSize = $sizeClasses[$size] ?? $sizeClasses['sm'];
    $iconSize = $iconClasses[$size] ?? $iconClasses['sm'];
    $label = $tooltip ?? __('Verified merchant');
@endphp

<span
    {{ $attributes->merge([
        'class' => "$badgeSize inline-flex shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground ring-2 ring-primary/15",
        'title' => $label,
        'aria-label' => $label,
        'role' => 'img',
    ]) }}
>
    <flux:icon.check class="{{ $iconSize }}" />
</span>