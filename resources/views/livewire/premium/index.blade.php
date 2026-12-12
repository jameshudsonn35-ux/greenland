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
                    <x-heroicon-o-sparkles class="size-4" aria-hidden="true" />
                    {{ $catalogCopy['eyebrow'] }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ $catalogCopy['headline'] }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80">{{ $catalogCopy['description'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" x-on:click="howOpen = true" aria-haspopup="dialog" :aria-expanded="howOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-heroicon-o-question-mark-circle class="size-4" aria-hidden="true" />
                    {{ $howItWorksCopy['title'] }}
                </button>
                <button type="button" wire:click="setTab('orders')" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep hover:bg-white/90">
                    <x-heroicon-o-clipboard-document-list class="size-4" aria-hidden="true" />
                    {{ __('My orders') }}
                    @if ($activeOrders > 0)
                        <span class="grid min-w-5 place-items-center rounded-full bg-primary px-1.5 py-0.5 text-[10px] text-white">{{ $activeOrders }}</span>
                    @endif
                </button>
            </div>
        </div>
    </header>

    <nav class="flex gap-1 border-b border-line" role="tablist" aria-label="{{ __('Premium subscriptions') }}">
        @foreach (['services' => [__('Browse subscriptions'), 'sparkles'], 'orders' => [__('My orders'), 'clipboard-document-list']] as $tab => [$label, $icon])
            <button type="button" role="tab" wire:click="setTab('{{ $tab }}')" aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}"
                @class([
                    '-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 px-3.5 text-xs font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary text-primary' => $activeTab === $tab,
                    'border-transparent text-muted hover:text-txt' => $activeTab !== $tab,
                ])>
                <x-dynamic-component :component="'heroicon-o-' . $icon" class="size-4" aria-hidden="true" />
                {{ $label }}
                @if ($tab === 'orders' && $activeOrders > 0)
                    <span class="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-bold text-primary-foreground">{{ $activeOrders }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    @if ($activeTab === 'orders')
        <livewire:premium.orders :selected-reference="$selectedOrderReference" :key="'premium-orders-'.$selectedOrderReference" />
    @else
        <div class="flex flex-col gap-3 sm:flex-row">
            <label class="relative flex-1">
                <span class="sr-only">{{ __('Search subscriptions') }}</span>
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <input type="search" wire:model.live.debounce.350ms="search" maxlength="100" placeholder="{{ __('Search subscriptions…') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 pl-10 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
            </label>
            <label>
                <span class="sr-only">{{ __('Sort subscriptions') }}</span>
                <select wire:model.live="sort" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 sm:w-56">
                    <option value="recommended">{{ __('Recommended') }}</option>
                    <option value="price_asc">{{ __('Price: low to high') }}</option>
                    <option value="price_desc">{{ __('Price: high to low') }}</option>
                    <option value="name">{{ __('Name A–Z') }}</option>
                </select>
            </label>
        </div>

        <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="{{ __('Subscription categories') }}">
            <button type="button" wire:click="selectCategory('')" aria-pressed="{{ $activeCategory === null ? 'true' : 'false' }}"
                @class([
                    'inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xl border px-3.5 text-xs font-bold',
                    'border-primary bg-primary text-primary-foreground' => $activeCategory === null,
                    'border-line bg-surface text-txt hover:border-primary/40' => $activeCategory !== null,
                ])>
                <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" /> {{ __('All') }}
            </button>
            @foreach ($categories as $category)
                @php
                    $active = $activeCategory?->id === $category->id;
                @endphp
                <button type="button" wire:key="premium-category-{{ $category->id }}" wire:click="selectCategory('{{ $category->slug }}')" aria-pressed="{{ $active ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xl border px-3.5 text-xs font-bold',
                        'border-primary bg-primary text-primary-foreground' => $active,
                        'border-line bg-surface text-txt hover:border-primary/40' => ! $active,
                    ])>
                        @if ($category->display['type'] === 'icon' && $category->display['icon'])
                            <x-dynamic-component :component="'heroicon-o-'.$category->display['icon']" class="size-4" aria-hidden="true" />
                        @else
                            <x-heroicon-o-sparkles class="size-4" aria-hidden="true" />
                        @endif
                    {{ $category->name }}
                    <span class="text-[10px] tabular-nums opacity-80">{{ $category->services_count }}</span>
                </button>
            @endforeach
        </nav>

        @if ($featured->isNotEmpty() && ! $activeCategory && ! filled($search))
            <section aria-labelledby="premium-featured-title">
                <h2 id="premium-featured-title" class="mb-3 flex items-center gap-2 text-base font-extrabold tracking-tight text-txt">
                    <x-heroicon-s-star class="size-4 text-warning" aria-hidden="true" /> {{ __('Popular right now') }}
                </h2>
                <div class="grid gap-3 sm:grid-cols-2 sm:gap-5 xl:grid-cols-3">
                    @foreach ($featured as $service)
                        <x-premium.service-card :service="$service" wire:key="premium-featured-{{ $service->id }}" />
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <div class="mb-3 flex items-baseline justify-between gap-3">
                <h2 class="text-base font-extrabold tracking-tight text-txt">{{ $activeCategory?->name ?? __('All subscriptions') }}</h2>
                <span class="text-xs text-muted tabular-nums">{{ trans_choice(':count service|:count services', $services->total(), ['count' => number_format($services->total())]) }}</span>
            </div>
            @if ($activeCategory?->description)
                <p class="mb-3 text-xs text-muted">{{ $activeCategory->description }}</p>
            @endif

            <div wire:loading.class="opacity-60" wire:target="search,sort,selectCategory,gotoPage,nextPage,previousPage" class="transition-opacity">
                @if ($services->isEmpty())
                    <div class="rounded-2xl border border-dashed border-line bg-surface px-6 py-14 text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary"><x-heroicon-o-sparkles class="size-6" aria-hidden="true" /></span>
                        <h3 class="mt-4 text-sm font-extrabold text-txt">{{ __('No subscriptions found') }}</h3>
                        <p class="mx-auto mt-1 max-w-xs text-xs text-muted">{{ __('Try another search or category. New plans will appear here when available.') }}</p>
                        <flux:button type="button" wire:click="clearFilters" variant="ghost" size="sm" class="mt-3">{{ __('Clear filters') }}</flux:button>
                    </div>
                @else
                    <div class="grid gap-3 sm:grid-cols-2 sm:gap-5 xl:grid-cols-3">
                        @foreach ($services as $service)
                            <x-premium.service-card :service="$service" wire:key="premium-service-{{ $service->id }}" />
                        @endforeach
                    </div>
                    @if ($services->hasPages())
                        <div class="mt-6">{{ $services->links() }}</div>
                    @endif
                @endif
            </div>
        </section>

        <x-ui.alert variant="brand" :title="$catalogCopy['disclaimer_title']">
            {{ $catalogCopy['disclaimer'] }}
        </x-ui.alert>
    @endif

    <livewire:premium.checkout />

    <div x-cloak x-show="howOpen" x-on:click.self="howOpen = false" class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 sm:items-center sm:p-5" role="presentation">
        <section x-trap.noscroll="howOpen" role="dialog" aria-modal="true" aria-labelledby="premium-how-title" class="max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-surface p-5 shadow-soft sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ $howItWorksCopy['eyebrow'] }}</p>
                    <h2 id="premium-how-title" class="mt-1 text-xl font-extrabold tracking-tight text-txt">{{ $howItWorksCopy['title'] }}</h2>
                </div>
                <button type="button" x-on:click="howOpen = false" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt hover:bg-surface-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-heroicon-m-x-mark class="size-5" aria-hidden="true" />
                </button>
            </div>
            <p class="mt-3 text-sm leading-relaxed text-muted">{{ $howItWorksCopy['intro'] }}</p>
            <ol class="mt-5 space-y-4">
                @foreach ($howItWorksCopy['steps'] as $step)
                    <li wire:key="premium-how-{{ $loop->index }}" class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-xs font-extrabold text-primary-foreground">{{ $loop->iteration }}</span>
                        <div class="text-sm">
                            <h3 class="font-extrabold text-txt">{{ $step['title'] }}</h3>
                            <p class="mt-0.5 leading-relaxed text-muted">{{ $step['description'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="mt-5">
                <x-ui.alert variant="warning" :title="$howItWorksCopy['safety_title']">
                    <span class="italic">{{ $howItWorksCopy['safety'] }}</span>
                </x-ui.alert>
            </div>
            <button type="button" x-on:click="howOpen = false" class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground hover:bg-primary-hover sm:w-auto">{{ $howItWorksCopy['close'] }}</button>
        </section>
    </div>
</section>
