@props(['item'])

@php
    $tones = [
        'success' => 'bg-success-soft text-success-ink',
        'info' => 'bg-info-soft text-info-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'primary' => 'bg-primary-soft text-primary-ink',
        'violet' => 'bg-chart-3/15 text-chart-3',
        'muted' => 'bg-surface-2 text-muted',
    ];
    $category = $item->category;
    $tag = $item->url ? 'a' : 'div';
@endphp

<li {{ $attributes->class([
    'group relative flex items-start gap-3.5 px-4 py-4 transition-colors hover:bg-surface-2/60 sm:px-5',
    'bg-primary-soft/40' => $item->unread,
]) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tones[$category->tone()] ?? $tones['muted'] }}" aria-hidden="true">
        <flux:icon :name="$category->icon()" class="size-5" />
    </span>

    <{{ $tag }}
        @if ($item->url)
            href="{{ $item->url }}"
            wire:navigate
            @if ($item->unread) wire:click="markAsRead(@js($item->id))" @endif
        @endif
        class="min-w-0 flex-1"
    >
        <div class="flex items-center gap-2">
            <h3 class="truncate text-sm font-semibold {{ $item->url ? 'group-hover:text-primary-ink' : '' }}">{{ $item->title }}</h3>
            @if ($item->unread)
                <span class="size-2 shrink-0 rounded-full bg-primary"><span class="sr-only">{{ __('Unread') }}</span></span>
            @endif
        </div>

        @if ($item->body !== '')
            <p class="mt-0.5 line-clamp-2 text-[13px] leading-relaxed text-muted">{{ $item->body }}</p>
        @endif

        <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 text-[11px] font-medium text-muted">
            <span>{{ $category->label() }}</span>
            <span aria-hidden="true">·</span>
            <time datetime="{{ $item->at->toIso8601String() }}" title="{{ $item->at->format('M j, Y · H:i') }}">{{ $item->at->diffForHumans() }}</time>
        </p>
    </{{ $tag }}>

    {{-- Always visible on touch screens; revealed on hover or keyboard focus on larger ones --}}
    <div class="flex shrink-0 items-center gap-1 sm:opacity-0 sm:transition-opacity sm:group-focus-within:opacity-100 sm:group-hover:opacity-100">
        @if ($item->unread)
            <button
                type="button"
                wire:click="markAsRead(@js($item->id))"
                title="{{ __('Mark as read') }}"
                aria-label="{{ __('Mark as read') }}"
                class="grid size-8 place-items-center rounded-lg text-muted transition hover:bg-primary-soft hover:text-primary-ink"
            ><flux:icon.check class="size-4" /></button>
        @endif

        <button
            type="button"
            x-on:click="$wire.pendingDeleteId = @js($item->id); $flux.modal('delete-notification').show()"
            title="{{ __('Delete') }}"
            aria-label="{{ __('Delete notification') }}"
            class="grid size-8 place-items-center rounded-lg text-muted transition hover:bg-danger-soft hover:text-danger-ink"
        ><flux:icon.trash class="size-4" /></button>
    </div>
</li>