@props(['label', 'value', 'icon', 'tone' => 'primary'])

@php
    $tones = [
        'primary' => 'bg-primary-soft text-primary-ink',
        'info' => 'bg-info-soft text-info-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'violet' => 'bg-chart-3/15 text-chart-3',
        'warning' => 'bg-warning-soft text-warning-ink',
        'success' => 'bg-success-soft text-success-ink',
        'secondary' => 'bg-secondary-soft text-secondary-ink',
    ];
@endphp

<div {{ $attributes->class('rounded-2xl border border-line bg-surface p-4') }}>
    <div class="mb-3 flex items-center justify-between gap-2">
        <span class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ $label }}</span>
        <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $tones[$tone] ?? $tones['primary'] }}">
            <flux:icon :name="$icon" class="size-4" />
        </span>
    </div>
    <div class="text-lg font-extrabold leading-none tabular-nums [overflow-wrap:anywhere] sm:text-xl">{{ $value }}</div>
</div>