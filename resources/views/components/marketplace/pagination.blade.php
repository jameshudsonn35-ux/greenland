@props(['paginator', 'links' => false])

@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 pt-2" aria-label="{{ __('Page navigation') }}">
        @if ($links)
            <a
                href="{{ $paginator->previousPageUrl() ?? '#' }}"
                aria-disabled="{{ $paginator->onFirstPage() ? 'true' : 'false' }}"
                @class([
                    'inline-flex h-11 items-center gap-1.5 rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary',
                    'pointer-events-none cursor-not-allowed opacity-40' => $paginator->onFirstPage(),
                ])
            >
                <flux:icon.chevron-left variant="mini" class="size-4" /> {{ __('Previous') }}
            </a>
        @else
            <button
                type="button"
                wire:click="previousPage"
                x-on:click="window.scrollTo({ top: 0 })"
                @disabled($paginator->onFirstPage())
                class="inline-flex h-11 items-center gap-1.5 rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary disabled:cursor-not-allowed disabled:opacity-40"
            >
                <flux:icon.chevron-left variant="mini" class="size-4" /> {{ __('Previous') }}
            </button>
        @endif

        <p class="text-sm font-semibold text-muted">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>

        @if ($links)
            <a
                href="{{ $paginator->nextPageUrl() ?? '#' }}"
                aria-disabled="{{ ! $paginator->hasMorePages() ? 'true' : 'false' }}"
                @class([
                    'inline-flex h-11 items-center gap-1.5 rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary',
                    'pointer-events-none cursor-not-allowed opacity-40' => ! $paginator->hasMorePages(),
                ])
            >
                {{ __('Next') }} <flux:icon.chevron-right variant="mini" class="size-4" />
            </a>
        @else
            <button
                type="button"
                wire:click="nextPage"
                x-on:click="window.scrollTo({ top: 0 })"
                @disabled(! $paginator->hasMorePages())
                class="inline-flex h-11 items-center gap-1.5 rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary disabled:cursor-not-allowed disabled:opacity-40"
            >
                {{ __('Next') }} <flux:icon.chevron-right variant="mini" class="size-4" />
            </button>
        @endif
    </nav>
@endif