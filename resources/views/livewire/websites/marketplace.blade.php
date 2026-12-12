<div x-data="{ howOpen: false }" x-on:keydown.escape.window="howOpen = false" class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
                <div class="absolute inset-24 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-6 lg:flex-nowrap">
            <div class="max-w-2xl lg:flex-1">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.globe-alt class="size-3.5" />
                    {{ __('Website marketplace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">
                    {{ __('Launch sooner with a ready-made website') }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Browse professionally prepared website packages, see exactly what is included, and pay safely from your wallet. Your payment is held for your project.') }}
                </p>
            </div>
            <nav class="flex shrink-0 flex-wrap gap-2" aria-label="{{ __('Website marketplace actions') }}">
                <button type="button" x-on:click="howOpen = true" aria-haspopup="dialog" aria-controls="website-how-it-works" :aria-expanded="howOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                    <flux:icon.question-mark-circle class="size-4" />
                    {{ __('How it works') }}
                </button>
                <a href="{{ route('websites.projects') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                    <flux:icon.rectangle-stack class="size-4" />
                    {{ __('My projects') }}
                </a>
                <a href="{{ route('websites.request') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                    <flux:icon.chat-bubble-left-right class="size-4" />
                    {{ __('Request a website') }}
                </a>
            </nav>
        </div>
    </header>

    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <h2 class="text-lg font-extrabold tracking-tight">{{ __('Explore ready-made websites') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Compare features, delivery times, and license terms before you choose.') }}</p>
        </div>
    </div>

    <div class="space-y-3">
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="relative min-w-60 flex-1">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" maxlength="100" placeholder="{{ __('Search website packages…') }}" aria-label="{{ __('Search website packages') }}" class="h-12 w-full rounded-2xl border border-line bg-surface pl-12 pr-4 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/15">
            </div>
            <div class="flex gap-2">
                <select wire:model.live="sort" aria-label="{{ __('Sort by') }}" class="h-12 min-w-0 flex-1 rounded-2xl border border-line bg-surface px-4 text-sm font-bold outline-none focus:border-primary sm:w-44 sm:flex-none">
                    <option value="featured">{{ __('Featured first') }}</option>
                    <option value="new">{{ __('Newest') }}</option>
                    <option value="popular">{{ __('Most popular') }}</option>
                    <option value="low">{{ __('Price: low to high') }}</option>
                    <option value="high">{{ __('Price: high to low') }}</option>
                </select>
                <button type="button" x-on:click="$refs.filters.showModal()" class="inline-flex h-12 shrink-0 items-center gap-2 rounded-2xl border border-line bg-surface px-4 text-sm font-bold transition hover:border-primary lg:hidden">
                    <flux:icon.funnel variant="mini" class="size-4" />
                    {{ __('Filters') }}
                    @if ($filterCount > 0)
                        <span class="grid size-5 place-items-center rounded-full bg-primary text-[10px] font-extrabold text-primary-foreground">{{ $filterCount }}</span>
                    @endif
                </button>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <div class="no-scrollbar -mx-1 min-w-0 flex-1 overflow-x-auto px-1 [mask-image:linear-gradient(to_right,transparent,#000_12px,#000_calc(100%-24px),transparent)]">
                <div class="flex w-max items-center gap-1.5 pr-6">
                    <button type="button" wire:click="selectCategory('')" @disabled($category === '') aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                        @class([
                            'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3.5 py-1.5 text-xs font-bold transition',
                            'border-primary bg-primary text-primary-foreground shadow-sm' => $category === '',
                            'border-line bg-surface text-muted hover:border-primary hover:text-txt' => $category !== '',
                        ])>
                        <flux:icon.squares-2x2 class="size-4" />{{ __('All') }}
                    </button>
                    @foreach ($categories as $item)
                        @php
                            $on = $category === $item->slug;
                        @endphp
                        <button type="button" wire:key="website-category-{{ $item->id }}" wire:click="selectCategory(@js($item->slug))"
                            @if ($on) aria-pressed="true" @endif
                            @class([
                                'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3.5 py-1.5 text-xs font-bold transition',
                                'border-primary bg-primary text-primary-foreground shadow-sm' => $on,
                                'border-line bg-surface text-muted hover:border-primary hover:text-txt' => ! $on,
                            ])>
                            {{ $item->name }}
                            <span @class(['tabular-nums text-[10px]', 'text-white/75' => $on, 'opacity-70' => ! $on])>{{ number_format($item->packages_count) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        @php
            $activeChips = [];
            if ($activeCategory) {
                $activeChips['category'] = $activeCategory->name;
            }
            if ($tech !== '') {
                $activeChips['tech'] = $tech;
            }
            if ($min !== '' || $max !== '') {
                $activeChips['price'] = $min !== '' && $max !== ''
                    ? "{$min} – {$max} {$currency}"
                    : ($min !== '' ? "{$min}+ {$currency}" : "≤ {$max} {$currency}");
            }
        @endphp
        @if ($activeChips)
            <div class="flex flex-wrap items-center gap-2" aria-label="{{ __('Active filters') }}">
                @foreach ($activeChips as $key => $label)
                    <button type="button" wire:key="website-filter-{{ $key }}" wire:click="clearFilter('{{ $key }}')"
                        aria-label="{{ __('Remove filter: :filter', ['filter' => $label]) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-primary-soft px-3 py-1.5 text-xs font-bold text-primary-ink transition hover:bg-surface-2">
                        {{ $label }}<flux:icon.x-mark variant="mini" class="size-3.5" />
                    </button>
                @endforeach
                <button type="button" wire:click="clear" class="text-xs font-extrabold text-muted underline underline-offset-4 hover:text-txt">{{ __('Clear all') }}</button>
            </div>
        @endif
    </div>

    <div class="grid gap-8 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="hidden lg:block" aria-label="{{ __('Website filters') }}">
            <div class="sticky top-24 space-y-6 rounded-3xl border border-line bg-surface p-5 shadow-soft">
                @include('livewire.websites.partials.filters', ['idPrefix' => 'desktop'])
            </div>
        </aside>

        <section class="min-w-0 flex-1 space-y-4" wire:loading.class="opacity-60" wire:target="search,category,tech,currency,min,max,sort,gotoPage,nextPage,previousPage,selectCategory,selectTechnology,clearFilter,clear">
            <div class="flex items-end justify-between gap-3">
                <h2 class="text-base font-extrabold tracking-tight">{{ $activeChips ? __('Matching websites') : __('Available packages') }}</h2>
                <p class="text-xs font-semibold text-muted" aria-live="polite">{{ trans_choice(':count package|:count packages', $packages->total(), ['count' => number_format($packages->total())]) }}</p>
            </div>

            @if ($packages->isEmpty())
                <div class="rounded-3xl border border-dashed border-line bg-surface p-10 text-center">
                    <span class="mx-auto mb-4 grid size-16 place-items-center rounded-2xl bg-surface-2 text-muted"><flux:icon.globe-alt class="size-8" /></span>
                    <h3 class="text-base font-extrabold">{{ $activeChips || $search !== '' ? __('No websites match these filters') : __('No website packages are listed yet') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-muted">{{ $activeChips || $search !== '' ? __('Try a different search, change the currency, or clear some filters.') : __('New ready-made website packages will appear here as soon as they are published.') }}</p>
                    @if ($activeChips || $search !== '')
                        <button type="button" wire:click="clear" class="mt-5 inline-flex h-10 items-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('Clear filters') }}</button>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($packages as $package)
                        <x-websites.package-card :package="$package" wire:key="website-package-{{ $package->id }}" />
                    @endforeach
                </div>
                <x-marketplace.pagination :paginator="$packages" />
            @endif
        </section>
    </div>

    <dialog x-ref="filters" wire:ignore.self x-on:click="if ($event.target === $refs.filters) $refs.filters.close()" aria-label="{{ __('Filters') }}"
        class="fixed inset-y-0 left-0 m-0 mr-auto h-dvh max-h-none w-[min(92vw,22rem)] max-w-none overflow-hidden border-r border-line bg-surface p-0 text-txt backdrop:bg-black/50 backdrop:backdrop-blur-sm">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-base font-extrabold">{{ __('Filters') }}</h2>
                <button type="button" x-on:click="$refs.filters.close()" aria-label="{{ __('Close filters') }}" class="grid size-10 place-items-center rounded-xl text-muted transition hover:bg-surface-2">
                    <flux:icon.x-mark class="size-5" />
                </button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto overscroll-contain p-5">
                @include('livewire.websites.partials.filters', ['idPrefix' => 'mobile', 'showFiltersHeading' => false])
            </div>
            <div class="border-t border-line p-4">
                <button type="button" x-on:click="$refs.filters.close()" class="h-12 w-full rounded-2xl bg-primary text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                    {{ __('Show :count results', ['count' => number_format($packages->total())]) }}
                </button>
            </div>
        </div>
    </dialog>

    <div x-cloak x-show="howOpen" x-on:click.self="howOpen = false" class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 sm:items-center sm:p-5" role="presentation">
        <section id="website-how-it-works" x-trap.noscroll="howOpen" role="dialog" aria-modal="true" aria-labelledby="website-how-title" class="max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-surface p-5 shadow-soft sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="website-how-title" class="text-xl font-extrabold tracking-tight text-txt">{{ __('How ready-made websites work') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('Choose a package with a clear scope and follow your project from your account.') }}</p>
                </div>
                <button type="button" x-on:click="howOpen = false" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt transition hover:bg-surface-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <flux:icon.x-mark class="size-5" />
                </button>
            </div>
            <ol class="mt-5 space-y-4">
                <li class="flex gap-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">1</span>
                    <div><h3 class="text-sm font-bold">{{ __('Choose your package') }}</h3><p class="mt-0.5 text-xs leading-relaxed text-muted">{{ __('Review the included pages, technologies, license, and delivery estimate before buying.') }}</p></div>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">2</span>
                    <div><h3 class="text-sm font-bold">{{ __('Pay securely from your wallet') }}</h3><p class="mt-0.5 text-xs leading-relaxed text-muted">{{ __('Your payment is recorded against a project and held securely while the work is underway.') }}</p></div>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">3</span>
                    <div><h3 class="text-sm font-bold">{{ __('Track the project') }}</h3><p class="mt-0.5 text-xs leading-relaxed text-muted">{{ __('Find your project reference, package scope, and payment status in My projects.') }}</p></div>
                </li>
            </ol>
            <button type="button" x-on:click="howOpen = false" class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                {{ __('Got it') }}
            </button>
        </section>
    </div>
</div>
