@props(['row'])

@php
    use App\Enums\ReferralRewardStatus;

    $chips = [
        'success' => 'bg-success-soft text-success-ink',
        'info' => 'bg-info-soft text-info-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'muted' => 'bg-surface-2 text-muted',
    ];
    $amountTone = [
        'success' => 'text-success-ink',
        'info' => 'text-info-ink',
        'warning' => 'text-warning-ink',
        'muted' => 'text-muted line-through',
    ];
@endphp

<div {{ $attributes->class('flex items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 transition hover:border-primary sm:gap-4 sm:p-4') }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-sm font-extrabold text-primary-ink sm:size-11" aria-hidden="true">{{ $row->initial }}</span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="truncate text-sm font-semibold">{{ $row->name }}</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $chips[$row->status->tone()] ?? $chips['muted'] }}">{{ $row->status->label() }}</span>
        </div>

        <div class="mt-0.5 text-[11px] leading-snug text-muted">{{ $row->activity }}</div>

        <div class="mt-0.5 text-[10px] text-muted">
            <time datetime="{{ $row->joinedAt->toIso8601String() }}" title="{{ $row->joinedAt->format('M j, Y · H:i') }}">{{ __('Joined :date', ['date' => $row->joinedAt->format('M j, Y')]) }}</time>
        </div>
    </div>

    <div class="shrink-0 space-y-1.5 text-right">
        @forelse ($row->rewards as $line)
            <div>
                <div class="text-sm font-extrabold tabular-nums sm:text-base {{ $amountTone[$line->status->tone()] ?? $amountTone['muted'] }}">
                    @if ($line->status !== ReferralRewardStatus::Reversed)+@endif{{ $line->amount->format() }}
                </div>
                <div class="text-[10px] font-medium {{ $line->status === ReferralRewardStatus::Paid ? 'text-success-ink' : 'text-muted' }}">{{ $line->status->label() }}</div>
            </div>
        @empty
            @if ($row->awaitingReward)
                <div class="text-[11px] font-medium text-warning-ink">{{ __('Reward processing') }}</div>
            @endif
        @endforelse
    </div>
</div>