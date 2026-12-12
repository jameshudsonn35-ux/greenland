@props(['row'])

@php
    $tones = [
        'success' => 'bg-success-soft text-success-ink',
        'info' => 'bg-info-soft text-info-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'violet' => 'bg-chart-3/15 text-chart-3',
        'muted' => 'bg-surface-2 text-muted',
    ];
    $voided = $row->isVoided();
@endphp

<div {{ $attributes->class('group flex items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 transition hover:border-primary sm:gap-4 sm:p-4') }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-xl sm:size-11 {{ $tones[$row->kind->tone()] ?? $tones['muted'] }}">
        <flux:icon :name="$row->kind->icon()" class="size-5" />
    </span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="truncate text-sm font-semibold">{{ $row->title }}</span>
            @if ($voided)
                <span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-semibold text-muted">{{ $row->state->label() }}</span>
            @elseif ($row->isPending())
                <span class="rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-semibold text-warning-ink">{{ $row->state->label() }}</span>
            @endif
        </div>

        <div class="mt-0.5 truncate text-[11px] text-muted">
            {{ $row->note }}@if ($row->fee) · {{ __('Fee :amount', ['amount' => $row->fee->format()]) }}@endif
        </div>

        <div class="mt-0.5 flex items-center gap-1.5 font-mono text-[10px] text-muted">
            <span>#{{ $row->ref }}</span><span aria-hidden="true">·</span>
            <time datetime="{{ $row->at->toIso8601String() }}" title="{{ $row->at->format('M j, Y · H:i') }}">{{ $row->at->format('M j, Y') }}</time>
        </div>
    </div>

    <div class="shrink-0 text-right">
        <div @class([
            'text-sm font-extrabold tabular-nums sm:text-base',
            'text-success-ink' => $row->isIncoming() && ! $voided,
            'text-muted line-through' => $voided,
        ])>{{ $row->direction->sign() }}{{ $row->amount->format() }}</div>

        @if ($row->isPending())
            <div class="text-[10px] font-medium text-warning-ink">{{ $row->status() }}</div>
        @endif
    </div>
</div>