@props(['label', 'tone' => ''])

@php
    $toneClasses = match ($tone) {
        'g' => 'bg-primary-soft text-primary-ink',
        'a' => 'bg-warning-soft text-warning-ink',
        'r' => 'bg-danger-soft text-danger-ink',
        default => 'bg-surface-2 text-muted',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-extrabold leading-tight whitespace-nowrap', $toneClasses]) }}>{{ $label }}</span>