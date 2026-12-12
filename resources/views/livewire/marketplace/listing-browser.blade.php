<div x-data class="space-y-8">
    {{-- Header --}}
    @if ($activeCategory)
        <section class="relative isolate overflow-hidden rounded-3xl border border-line">
            @if ($activeCategory->bannerUrl ?? $activeCategory->imageUrl)
                <img src="{{ $activeCategory->bannerUrl ?? $activeCategory->imageUrl }}" alt="" class="absolute inset-0 -z-10 size-full object-cover">
                <div class="absolute inset-0 -z-10 bg-linear-to-r from-black/75 via-black/45 to-black/10"></div>
            @else
                <div class="absolute inset-0 -z-10 bg-brand"></div>
            @endif
            <div class="space-y-2 p-6 text-white sm:p-10">
                <button type="button" wire:click="selectCategory(null)" class="inline-flex items-center gap-1 text-xs font-bold text-white/80 hover:text-white">
                    <flux:icon.chevron-left variant="mini" class="size-3.5" /> {{ __('All categories') }}
                </button>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-4xl">{{ $activeCategory->name }}</h1>
                @if ($activeCategory->description)
                    <p class="max-w-2xl text-sm text-white/85 sm:text-base">{{ $activeCategory->description }}</p>
                @endif
            </div>
        </section>
    @else
        <header class="space-y-2">
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-4xl">{{ __('Marketplace') }}</h1>
            <p class="max-w-2xl text-sm text-muted sm:text-base">{{ __('Verified listings from sellers and from :app. Everything is reviewed before it goes live.', ['app' => setting('site.name', config('app.name'))]) }}</p>
        </header>
    @endif

    {{-- Category tiles --}}
    @if ($tree !== [])
        <section aria-label="{{ __('Categories') }}">
            <div class="no-scrollbar -mx-1 flex gap-3 overflow-x-auto px-1 pb-1">
                @foreach ($tree as $node)
                    <x-marketplace.category-tile
                        :category="$node"
                        :active="$filters->category === $node->slug"
                        wire:key="tile-{{ $node->id }}"
                    />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-60 flex-1">
            <flux:icon.magnifying-glass class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
            <input type="search" wire:model.live.debounce.400ms="search" maxlength="{{ config('marketplace.search.max_length') }}" placeholder="{{ __('Search listings, platforms or categories') }}" aria-label="{{ __('Search listings') }}" class="h-12 w-full rounded-2xl border border-line bg-surface pl-12 pr-4 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/15">
        </div>

        <select wire:model.live="sort" aria-label="{{ __('Sort listings') }}" class="h-12 rounded-2xl border border-line bg-surface px-4 text-sm font-bold outline-none focus:border-primary">
            @foreach ($sorts as $value => $name)
                <option value="{{ $value }}" @selected($filters->sort === $value)>{{ __($name) }}</option>
            @endforeach
        </select>

        <button type="button" x-on:click="$refs.filters.showModal()" class="inline-flex h-12 items-center gap-2 rounded-2xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary lg:hidden">
            <flux:icon.funnel variant="mini" class="size-4" /> {{ __('Filters') }}
        </button>
    </div>

    {{-- Active filters --}}
    @php
        $chips = array_filter([
            $filters->search !== '' ? ['search', '“'.$filters->search.'”'] : null,
            $filters->category !== null && $activeCategory ? ['category', $activeCategory->name] : null,
            $filters->platform !== null ? ['platform', $filters->platform] : null,
            $filters->instantOnly ? ['instant', __('Instant delivery')] : null,
            $filters->inStockOnly ? ['inStock', __('In stock')] : null,
            ($filters->minPrice !== null || $filters->maxPrice !== null) ? ['price', __('Price: :min – :max', ['min' => $filters->minPrice ?? '0', 'max' => $filters->maxPrice ?? '∞'])] : null,
        ]);
    @endphp

    @if ($chips !== [])
        <div class="flex flex-wrap items-center gap-2" aria-label="{{ __('Active filters') }}">
            @foreach ($chips as [$key, $text])
                <button type="button" wire:click="removeFilter('{{ $key }}')" class="inline-flex items-center gap-1.5 rounded-full bg-primary-soft px-3 py-1.5 text-xs font-bold text-primary-ink hover:bg-surface-2">
                    {{ $text }} <flux:icon.x-mark variant="mini" class="size-3.5" />
                    <span class="sr-only">{{ __('Remove filter') }}</span>
                </button>
            @endforeach
            <button type="button" wire:click="clearFilters" class="text-xs font-extrabold text-muted underline underline-offset-4 hover:text-txt">{{ __('Clear all') }}</button>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[16rem_minmax(0,1fr)]">
        {{-- Filters: sidebar on desktop --}}
        <aside class="hidden lg:block">
            <div class="sticky top-24 space-y-6 rounded-3xl border border-line bg-surface p-5 shadow-soft">
                @include('livewire.marketplace.partials.filters', ['idPrefix' => 'desk'])
            </div>
        </aside>

        {{-- Results --}}
        <section
            class="min-w-0 space-y-6"
            wire:loading.class="opacity-60 pointer-events-none"
            wire:loading.attr="inert"
            wire:target="search,category,sort,instant,inStock,platform,minPrice,maxPrice,gotoPage,nextPage,previousPage,selectCategory,removeFilter,clearFilters"
        >
            @if ($featured->isNotEmpty())
                <div class="space-y-3">
                    <h2 class="text-lg font-extrabold tracking-tight">{{ __('Featured') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($featured as $item)
                            <x-marketplace.listing-card
                                :listing="$item"
                                :favorite-product-ids="$favoriteProductIds"
                                favorite-key-prefix="featured"
                                wire:key="featured-{{ $item->id }}"
                            />
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-end justify-between gap-3">
                <h2 class="text-lg font-extrabold tracking-tight">{{ $filters->isDefault() ? __('All listings') : __('Results') }}</h2>
                <p class="text-xs font-semibold text-muted" aria-live="polite">{{ trans_choice(':count listing|:count listings', $listings->total(), ['count' => number_format($listings->total())]) }}</p>
            </div>

            @if ($listings->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-surface p-10 text-center">
                    <div class="mx-auto mb-3 grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted"><flux:icon.magnifying-glass class="size-6" /></div>
                    <h3 class="text-base font-extrabold">{{ __('No listings found') }}</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-muted">{{ $filters->isDefault() ? __('New listings appear here as soon as they are reviewed and published.') : __('Try a different search or remove some filters.') }}</p>
                    @unless ($filters->isDefault())
                        <button type="button" wire:click="clearFilters" class="mt-5 inline-flex h-11 items-center rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('Reset filters') }}</button>
                    @endunless
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    @foreach ($listings as $item)
                        <x-marketplace.listing-card
                            :listing="$item"
                            :favorite-product-ids="$favoriteProductIds"
                            favorite-key-prefix="listing"
                            wire:key="listing-{{ $item->id }}"
                        />
                    @endforeach
                </div>

                <x-marketplace.pagination :paginator="$listings" />
            @endif
        </section>
    </div>

    {{-- Filters: drawer on mobile --}}
    <dialog x-ref="filters" wire:ignore.self x-on:click="if ($event.target === $refs.filters) $refs.filters.close()" aria-label="{{ __('Filters') }}"
            class="fixed inset-y-0 left-0 m-0 mr-auto h-dvh max-h-none w-[min(92vw,22rem)] max-w-none overflow-hidden border-r border-line bg-surface p-0 text-txt backdrop:bg-black/50 backdrop:backdrop-blur-sm">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-base font-extrabold">{{ __('Filters') }}</h2>
                <button type="button" x-on:click="$refs.filters.close()" aria-label="{{ __('Close filters') }}" class="grid size-10 place-items-center rounded-xl text-muted hover:bg-surface-2"><flux:icon.x-mark class="size-5" /></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto overscroll-contain p-5">
                @include('livewire.marketplace.partials.filters', ['idPrefix' => 'mob'])
            </div>
            <div class="border-t border-line p-4">
                <button type="button" x-on:click="$refs.filters.close()" class="h-12 w-full rounded-2xl bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('Show :count results', ['count' => number_format($listings->total())]) }}</button>
            </div>
        </div>
    </dialog>
</div>
