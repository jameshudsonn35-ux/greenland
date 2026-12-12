@php
    $buttonSize = $size === 'lg' ? 'size-11' : 'size-10';
    $iconSize = $size === 'lg' ? 'size-5' : 'size-[1.125rem]';
@endphp

<div class="contents">
    @auth
        <button
            type="button"
            wire:click="toggle"
            wire:loading.attr="disabled"
            wire:target="toggle"
            aria-label="{{ $isFavorited ? __('Remove from favorites') : __('Save to favorites') }}"
            aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
            @class([
                'group relative z-20 inline-grid shrink-0 place-items-center rounded-full border border-line/80 bg-surface/95 shadow-sm backdrop-blur transition duration-200 hover:-translate-y-0.5 hover:border-danger/30 hover:text-danger hover:shadow-md active:scale-95 disabled:cursor-wait disabled:opacity-60',
                $buttonSize,
                'text-danger' => $isFavorited,
                'text-muted' => ! $isFavorited,
            ])
        >
            <span wire:loading.class="animate-pulse" wire:target="toggle">
                <flux:icon.heart
                    :variant="$isFavorited ? 'solid' : 'outline'"
                    @class([$iconSize, 'transition-transform group-hover:scale-110'])
                />
            </span>
        </button>
    @else
        <a
            href="{{ route('login') }}"
            aria-label="{{ __('Sign in to save this listing') }}"
            title="{{ __('Sign in to save this listing') }}"
            @class([
                'relative z-20 inline-grid shrink-0 place-items-center rounded-full border border-line/80 bg-surface/95 text-muted shadow-sm backdrop-blur transition duration-200 hover:-translate-y-0.5 hover:border-danger/30 hover:text-danger hover:shadow-md',
                $buttonSize,
            ])
        >
            <flux:icon.heart variant="outline" @class($iconSize) />
        </a>
    @endauth
</div>
