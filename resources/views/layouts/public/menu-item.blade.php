@props(['item', 'compact' => false])

@php
    $linked = filled($item['url']);
    $tag = $linked ? 'a' : 'span';
@endphp

<{{ $tag }}
    @if ($linked) href="{{ $item['url'] }}" @else aria-disabled="true" @endif
    {{ $attributes->class([
        'flex items-start gap-3 rounded-2xl',
        'p-2.5' => ! $compact,
        'p-2' => $compact,
        'hover:bg-surface-2' => $linked,
        'opacity-70' => ! $linked,
    ]) }}
    style="--tone: {{ $item['tone'] }}"
>
    <span
        @class([
            'grid shrink-0 place-items-center rounded-xl bg-[color-mix(in_srgb,var(--tone)_14%,var(--surface-2))] text-(--tone)',
            'size-10' => ! $compact,
            'size-9' => $compact,
        ])
    >
        <flux:icon :name="$item['icon']" class="size-5" />
    </span>

    <span class="min-w-0">
        <span class="flex flex-wrap items-center gap-1.5 text-sm font-extrabold text-txt">
            {{ __($item['label']) }}
            @if ($item['soon'])
                <span class="rounded-full border border-line bg-surface-2 px-1.5 py-0.5 text-[0.6rem] font-extrabold text-muted">{{ __('Soon') }}</span>
            @endif
        </span>

        @unless ($compact)
            <span class="mt-0.5 block text-xs leading-snug text-muted">{{ __($item['description']) }}</span>
        @endunless
    </span>
</{{ $tag }}>