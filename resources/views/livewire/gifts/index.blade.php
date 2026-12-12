<section class="space-y-5" x-data="{ howOpen: false }" x-on:keydown.escape.window="howOpen = false">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute -right-36 top-1/2 size-80 -translate-y-1/2 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                    {{ __(config('gifting.copy.page.eyebrow')) }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __(config('gifting.copy.page.title')) }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80">{{ __(config('gifting.copy.page.description')) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" x-on:click="howOpen = true" aria-haspopup="dialog" aria-controls="gifting-how-it-works" :aria-expanded="howOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-heroicon-o-question-mark-circle class="size-4" aria-hidden="true" />
                    {{ __(config('gifting.copy.page.how_it_works_button')) }}
                </button>
                <button type="button" wire:click="setTab('orders')" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                    <x-heroicon-o-clipboard-document-list class="size-4" aria-hidden="true" />
                    {{ __(config('gifting.copy.page.my_orders_button')) }}
                    @if ($activeOrders > 0)
                        <span class="grid min-w-5 place-items-center rounded-full bg-primary px-1.5 py-0.5 text-[10px] text-white">{{ $activeOrders }}</span>
                    @endif
                </button>
            </div>
        </div>
    </header>

    <nav class="flex gap-1 border-b border-line" role="tablist" aria-label="{{ __('Gifting') }}">
        @foreach (['shop' => [__(config('gifting.copy.page.browse_gifts_tab')), 'gift'], 'orders' => [__(config('gifting.copy.page.my_orders_button')), 'clipboard-document-list']] as $tab => [$label, $icon])
            <button type="button" role="tab" wire:click="setTab('{{ $tab }}')" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}"
                @class([
                    '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-3.5 text-xs font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary text-primary' => $activeTab === $tab,
                    'border-transparent text-muted hover:text-txt' => $activeTab !== $tab,
                ])>
                <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-4" aria-hidden="true" />
                {{ $label }}
                @if ($tab === 'orders' && $activeOrders > 0)
                    <span class="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-bold text-primary-foreground">{{ $activeOrders }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    @if ($activeTab === 'orders')
        <livewire:gifts.my-orders :selected-reference="$selectedOrderReference" :key="'gift-orders-'.$selectedOrderReference" />
    @else
        <div class="flex flex-col gap-3 sm:flex-row">
            <label class="relative flex-1">
                <span class="sr-only">{{ __('Search gifts') }}</span>
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <input type="search" wire:model.live.debounce.350ms="search" maxlength="100" placeholder="{{ __(config('gifting.copy.page.search_placeholder')) }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 pl-10 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
            </label>
            <label>
                <span class="sr-only">{{ __('Sort gifts') }}</span>
                <select wire:model.live="sort" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-56">
                    <option value="recommended">{{ __('Recommended') }}</option>
                    <option value="newest">{{ __('Newest') }}</option>
                    <option value="price_asc">{{ __('Price: low to high') }}</option>
                    <option value="price_desc">{{ __('Price: high to low') }}</option>
                    <option value="popular">{{ __('Most popular') }}</option>
                </select>
            </label>
        </div>

        <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="{{ __('Gift categories') }}">
            <button type="button" wire:click="selectCategory('')" aria-pressed="{{ $activeCategory === null ? 'true' : 'false' }}"
                @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary bg-primary text-primary-foreground' => $activeCategory === null,
                    'border-line bg-surface text-txt hover:border-primary/40' => $activeCategory !== null,
                ])>
                <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" />
                {{ __('All gifts') }}
            </button>
            @foreach ($categories as $giftCategory)
                <button type="button" wire:key="gift-category-{{ $giftCategory->id }}" wire:click="selectCategory('{{ $giftCategory->slug }}')" aria-pressed="{{ $activeCategory?->id === $giftCategory->id ? 'true' : 'false' }}"
                    @class([
                        'inline-flex shrink-0 items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                        'border-primary bg-primary text-primary-foreground' => $activeCategory?->id === $giftCategory->id,
                        'border-line bg-surface text-txt hover:border-primary/40' => $activeCategory?->id !== $giftCategory->id,
                    ])>
                    <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                    {{ $giftCategory->name }}
                    <span class="text-[10px] opacity-70">{{ $giftCategory->gifts_count }}</span>
                </button>
            @endforeach
        </nav>

        <div wire:loading.class="opacity-60" wire:target="search,sort,selectCategory,gotoPage,nextPage,previousPage" class="transition">
            @if ($gifts->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($gifts as $gift)
                        @php
                            $imageUrl = $gift->imageUrl();
                        @endphp
                        <article wire:key="gift-{{ $gift->id }}" class="group flex flex-col overflow-hidden rounded-3xl border border-line bg-surface shadow-soft transition duration-300 hover:-translate-y-1 hover:border-primary/40 hover:shadow-md">
                            <div class="relative aspect-[4/3] overflow-hidden bg-primary-soft">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ $gift->name }}" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    <div class="grid size-full place-items-center bg-gradient-to-br from-primary/10 via-primary-soft to-surface-2 text-primary">
                                        <x-heroicon-o-gift class="size-16 opacity-75" aria-hidden="true" />
                                    </div>
                                @endif
                                @if ($gift->badge)
                                    <span class="absolute left-3 top-3 rounded-full bg-surface/95 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary shadow-sm">{{ __(str_replace('_', ' ', $gift->badge)) }}</span>
                                @elseif ($gift->is_featured)
                                    <span class="absolute left-3 top-3 rounded-full bg-surface/95 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary shadow-sm">{{ __('Featured') }}</span>
                                @endif
                                @if ($gift->lowStock())
                                    <span class="absolute right-3 top-3 rounded-full bg-warning/10 px-2.5 py-1 text-[10px] font-extrabold text-warning">{{ __('Only :count left', ['count' => $gift->lowStock()]) }}</span>
                                @endif
                            </div>

                            <div class="flex flex-1 flex-col p-4 sm:p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ $gift->category?->name }}</p>
                                        <h2 class="mt-1 truncate text-base font-extrabold text-txt">{{ $gift->name }}</h2>
                                    </div>
                                    @if ($gift->hasDiscount())
                                        <span class="shrink-0 rounded-full bg-success/10 px-2 py-1 text-[10px] font-extrabold text-success">{{ __(':percent% off', ['percent' => $gift->discountPercent()]) }}</span>
                                    @endif
                                </div>

                                @if ($gift->short_description)
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-muted">{{ $gift->short_description }}</p>
                                @endif

                                <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <div class="text-lg font-extrabold tabular-nums text-txt">{{ $gift->priceMoney() }}</div>
                                        @if ($gift->hasDiscount())
                                            <div class="text-xs tabular-nums text-muted line-through">{{ $gift->compareAtMoney() }}</div>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-muted">
                                        <x-heroicon-o-truck class="size-4 text-primary" aria-hidden="true" />
                                        {{ __(':range delivery', ['range' => $gift->deliveryRangeLabel()]) }}
                                    </span>
                                </div>

                                <button type="button" wire:click="$dispatch('open-gift', { giftId: {{ (int) $gift->getKey() }} })" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2">
                                    <x-heroicon-o-heart class="size-4" aria-hidden="true" />
                                    {{ __('Send this gift') }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($gifts->hasPages())
                    <div class="mt-5">{{ $gifts->links() }}</div>
                @endif
            @else
                <div class="rounded-3xl border border-dashed border-line bg-surface px-6 py-14 text-center">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary"><x-heroicon-o-gift class="size-7" aria-hidden="true" /></span>
                    <h2 class="mt-4 text-base font-extrabold text-txt">{{ __(config('gifting.copy.empty_state.title')) }}</h2>
                    <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted">{{ __(config('gifting.copy.empty_state.description')) }}</p>
                    @if ($search !== '' || $category !== '')
                        <button type="button" wire:click="clearFilters" class="mt-4 text-xs font-extrabold text-primary hover:underline">{{ __('Clear filters') }}</button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <livewire:gifts.send-gift />

    <div x-cloak x-show="howOpen" x-on:click.self="howOpen = false" class="fixed inset-0 z-[110] flex items-end justify-center bg-black/55 backdrop-blur-sm sm:items-center sm:p-4" role="presentation">
        <section x-trap.noscroll="howOpen" role="dialog" aria-modal="true" aria-labelledby="gifting-how-title" id="gifting-how-it-works" class="max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl border border-line bg-surface p-5 shadow-soft sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div> 
                    <h2 id="gifting-how-title" class="mt-3 text-xl font-extrabold text-txt">{{ __(config('gifting.copy.how_it_works.title')) }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __(config('gifting.copy.how_it_works.intro')) }}</p>
                </div>
                <button type="button" x-on:click="howOpen = false" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt transition hover:bg-surface-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                </button>
            </div>

            <ol class="mt-5 space-y-3">
                @foreach (config('gifting.copy.how_it_works.steps', []) as $step)
                    <li wire:key="gift-how-step-{{ $loop->index }}" class="flex gap-3 rounded-2xl border border-line bg-surface-2/50 p-3.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-xs font-extrabold text-primary-foreground">{{ $loop->iteration }}</span>
                        <span>
                            <span class="block text-sm font-bold text-txt">{{ __($step['title']) }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-muted">{{ __($step['description']) }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>

            <div class="mt-4 flex items-start gap-2 rounded-xl bg-info/10 p-3 text-xs leading-relaxed text-info">
                <x-heroicon-o-lock-closed class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <p>{{ __(config('gifting.copy.how_it_works.safety')) }}</p>
            </div>

            <button type="button" x-on:click="howOpen = false" class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover sm:w-auto">{{ __(config('gifting.copy.how_it_works.close')) }}</button>
        </section>
    </div>
</section>
