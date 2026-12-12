@php
    $field = 'mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20';
    $chip = 'rounded-full border border-line bg-surface px-3 py-2 text-xs font-bold text-muted transition aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary';
    $pickerTitle = match ($picker) {
        'asset' => __('Choose a crypto asset'),
        'fiat' => __('Choose a currency'),
        'network' => __('Choose a network'),
        default => '',
    };
    $siteName = app(\App\Support\SiteHead::class)->siteName();
    $transferNotice = config('p2p.market.transfer_notice');
@endphp

<section id="p2p-offers" aria-labelledby="p2p-offers-title" class="space-y-5" x-data="{ safetyOpen: false }" x-on:keydown.escape.window="safetyOpen = false">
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
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-lucide-arrow-left-right class="size-3.5" aria-hidden="true" />
                    {{ __('Greenland P2P marketplace') }}
                </p>
                <h1 id="p2p-offers-title" class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">
                    {{ __('Buy crypto') }}
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Compare verified merchants, choose your network, and pay from your Greenland wallet. Funds stay on hold until you confirm the crypto arrived.') }}
                </p>
            </div>

            <nav class="flex flex-wrap gap-2" aria-label="{{ __('P2P marketplace actions') }}">
                @auth
                    <a href="{{ route('p2p.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('My orders') }}</a>
                    <a href="{{ route('p2p.help') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('How it works') }}</a>
                    <a href="{{ route('merchant.p2p.ads') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Post a sell offer') }}</a>
                @else
                    <a href="{{ route('p2p.help') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('How it works') }}</a>
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Sign in to trade') }}</a>
                @endauth
                <button type="button" x-on:click="safetyOpen = true" aria-haspopup="dialog" aria-controls="p2p-transfer-safety" :aria-expanded="safetyOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-lucide-shield-alert class="size-4" aria-hidden="true" />
                    {{ __($transferNotice['action_label']) }}
                </button>
            </nav>
        </div>
    </header>

    @unless ($canTrade)
        <aside class="relative isolate overflow-hidden rounded-2xl border border-warning/25 bg-gradient-to-r from-warning/15 via-warning/5 to-surface px-4 py-4 shadow-soft sm:px-5" role="status">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning/15 text-warning ring-1 ring-warning/20" aria-hidden="true">
                    <x-lucide-circle-alert class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-extrabold text-txt">{{ __('Trading is temporarily paused') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('New P2P orders are unavailable right now. Existing orders can still be managed from your order history.') }}</p>
                    @auth
                        <a href="{{ route('p2p.orders') }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">
                            {{ __('View my orders') }}
                            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                    @endauth
                </div>
            </div>
        </aside>
    @endunless

    <div class="space-y-5 rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-6">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <button type="button" wire:click="openPicker('asset')" aria-haspopup="dialog" class="flex min-h-[72px] items-center gap-3 rounded-2xl border border-line bg-surface-2 px-4 text-left transition hover:border-primary">
            @if ($selectedAsset)
                <x-p2p.asset-mark :asset="$selectedAsset" size="md" />
            @else
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-sm font-extrabold text-primary" aria-hidden="true">{{ mb_substr($filters->asset, 0, 1) }}</span>
            @endif
            <span class="min-w-0 flex-1">
                <span class="block text-[11px] font-semibold text-muted">{{ __('Crypto asset') }}</span>
                <span class="mt-0.5 block truncate text-sm font-extrabold text-txt">{{ $filters->asset }} <span class="font-medium text-muted">{{ $selectedAsset?->name }}</span></span>
            </span>
            <x-lucide-chevron-down class="size-4 shrink-0 text-muted" aria-hidden="true" />
        </button>
        <button type="button" wire:click="openPicker('fiat')" aria-haspopup="dialog" class="flex min-h-[72px] items-center gap-3 rounded-2xl border border-line bg-surface-2 px-4 text-left transition hover:border-primary">
            @if ($selectedFiat?->flag_code)
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface">
                    <span class="fi fi-{{ $selectedFiat->flag_code }} text-xl" role="img" aria-label="{{ __(':currency flag', ['currency' => $selectedFiat->code]) }}"></span>
                </span>
            @else
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface text-sm font-extrabold text-primary" aria-hidden="true">{{ $selectedFiat?->glyph ?: $filters->fiat }}</span>
            @endif
            <span class="min-w-0 flex-1">
                <span class="block text-[11px] font-semibold text-muted">{{ __('Pay with') }}</span>
                <span class="mt-0.5 block truncate text-sm font-extrabold text-txt">{{ $filters->fiat }}</span>
            </span>
            <x-lucide-chevron-down class="size-4 shrink-0 text-muted" aria-hidden="true" />
        </button>
        <button type="button" wire:click="openPicker('network')" aria-haspopup="dialog" class="flex min-h-[72px] items-center gap-3 rounded-2xl border border-line bg-surface-2 px-4 text-left transition hover:border-primary">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface text-xs font-extrabold text-primary" aria-hidden="true">{{ $filters->network ?? 'ALL' }}</span>
            <span class="min-w-0 flex-1">
                <span class="block text-[11px] font-semibold text-muted">{{ __('Network') }}</span>
                <span class="mt-0.5 block truncate text-sm font-extrabold text-txt">{{ $selectedNetworkName ?? __('All networks') }}</span>
            </span>
            <x-lucide-chevron-down class="size-4 shrink-0 text-muted" aria-hidden="true" />
        </button>
        <label class="block rounded-2xl border border-line bg-surface-2 px-4 py-2.5">
            <span class="text-[11px] font-semibold text-muted">{{ __('Amount you want to pay') }}</span>
            <input type="text" inputmode="decimal" wire:model.live.debounce.500ms="amount" maxlength="20" placeholder="{{ __('Any amount') }}" aria-label="{{ __('Amount you want to pay') }}" class="mt-1 w-full bg-transparent text-sm font-extrabold text-txt outline-none placeholder:font-medium placeholder:text-muted focus:ring-0">
        </label>
        </div>

        <div class="grid gap-3 lg:grid-cols-3">
        <div class="rounded-2xl border border-line bg-surface p-3.5">
            <h2 class="mb-2 px-1 text-[11px] font-bold uppercase tracking-wide text-muted">{{ __('Completion rate') }}</h2>
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Minimum completion rate') }}">
                <button type="button" wire:click="setMinRate('')" aria-pressed="{{ $filters->minRate === null ? 'true' : 'false' }}" class="{{ $chip }}">{{ __('Any') }}</button>
                @foreach ([90, 95, 98] as $rate)
                    <button type="button" wire:click="setMinRate('{{ $rate }}')" aria-pressed="{{ $filters->minRate === $rate ? 'true' : 'false' }}" class="{{ $chip }}">{{ $rate }}%+</button>
                @endforeach
            </div>
        </div>
        <div class="rounded-2xl border border-line bg-surface p-3.5">
            <h2 class="mb-2 px-1 text-[11px] font-bold uppercase tracking-wide text-muted">{{ __('Completed trades') }}</h2>
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Minimum completed trades') }}">
                <button type="button" wire:click="setMinTrades('')" aria-pressed="{{ $filters->minTrades === null ? 'true' : 'false' }}" class="{{ $chip }}">{{ __('Any') }}</button>
                @foreach ([10, 50, 100, 500] as $count)
                    <button type="button" wire:click="setMinTrades('{{ $count }}')" aria-pressed="{{ $filters->minTrades === $count ? 'true' : 'false' }}" class="{{ $chip }}">{{ number_format($count) }}+</button>
                @endforeach
            </div>
        </div>
        <div class="rounded-2xl border border-line bg-surface p-3.5">
            <h2 class="mb-2 px-1 text-[11px] font-bold uppercase tracking-wide text-muted">{{ __('Sort offers') }}</h2>
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Sort offers') }}">
                <button type="button" wire:click="setSort('price')" aria-pressed="{{ $filters->sort === 'price' ? 'true' : 'false' }}" class="{{ $chip }}">{{ __('Lowest price') }}</button>
                <button type="button" wire:click="setSort('rate')" aria-pressed="{{ $filters->sort === 'rate' ? 'true' : 'false' }}" class="{{ $chip }}">{{ __('Best completion') }}</button>
                <button type="button" wire:click="setSort('trades')" aria-pressed="{{ $filters->sort === 'trades' ? 'true' : 'false' }}" class="{{ $chip }}">{{ __('Most trades') }}</button>
            </div>
        </div>
        </div>

        @if ($filtered)
            <button type="button" wire:click="clearFilters" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:underline"><x-lucide-x class="size-3.5" aria-hidden="true" />{{ __('Clear filters') }}</button>
        @endif
    </div>

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="asset,fiat,network,amount,minRate,minTrades,sort,selectPickerOption,setMinRate,setMinTrades,setSort,clearFilters,gotoPage,nextPage,previousPage">
        @forelse ($offers as $offer)
            <article wire:key="offer-{{ $offer->reference }}" class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:gap-4">
                <x-ui.avatar :name="$offer->merchant" :src="$offer->avatarUrl" size="md" aria-hidden="true" />
                <div class="min-w-0">
                    <h2 class="flex items-center gap-1.5 text-sm font-extrabold text-txt">
                        <span class="truncate">{{ $offer->merchant }}</span>
                        <span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary text-white" aria-label="{{ __('Verified merchant') }}"><x-lucide-check class="size-2.5" aria-hidden="true" /></span>
                        @if ($offer->isOwn)
                            <span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-bold text-muted">{{ __('Your offer') }}</span>
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs font-semibold text-muted">
                        @if ($offer->completionRate !== null)
                            {{ $offer->completionRate }}% {{ __('completion') }}<span aria-hidden="true"> · </span>
                        @endif
                        {{ trans_choice(':count trade|:count trades', $offer->trades, ['count' => number_format($offer->trades)]) }}
                        @if ($offer->releaseMinutes !== null)
                            <span aria-hidden="true"> · </span>{{ __('releases in about :minutes min', ['minutes' => $offer->releaseMinutes]) }}
                        @endif
                    </p>
                    <div class="mt-1 flex items-center gap-2 text-xs font-semibold text-muted">
                        @if ($selectedAsset)
                            <x-p2p.asset-mark :asset="$selectedAsset" size="xs" />
                        @endif
                        <span>{{ $offer->fiat }} {{ $offer->minLabel }} – {{ $offer->fiat }} {{ $offer->maxLabel }}
                            <span aria-hidden="true"> · </span>{{ __(':quantity :asset available', ['quantity' => $offer->availableLabel, 'asset' => $offer->asset]) }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ $offer->network }}</span>
                        <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ __('Seller transfer deadline: :minutes min', ['minutes' => $offer->fulfilMinutes]) }}</span>
                        @if ($offer->verifiedBuyersOnly)
                            <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ __('Identity-verified buyers only') }}</span>
                        @endif
                    </div>
                    @if ($offer->terms !== null)
                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-muted">{{ $offer->terms }}</p>
                    @endif
                </div>

                <div class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:block sm:text-right">
                    <div>
                        <p class="text-lg font-extrabold text-txt">{{ $offer->fiat }} {{ $offer->priceLabel }}</p>
                        <p class="text-xs font-semibold text-muted">{{ __('per :asset', ['asset' => $offer->asset]) }}</p>
                    </div>
                    @if ($canTrade && ! $offer->isOwn)
                        <button type="button" wire:click="openBuy('{{ $offer->reference }}')" class="mt-2 inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground transition hover:bg-primary-hover">{{ __('Buy crypto') }}</button>
                    @elseif (! auth()->check() && ! $offer->isOwn)
                        <a href="{{ route('login') }}" class="mt-2 inline-flex min-h-10 items-center justify-center rounded-xl border border-line bg-surface px-4 text-xs font-bold text-muted hover:border-primary">{{ __('Sign in') }}</a>
                    @else
                        <span aria-disabled="true" class="mt-2 inline-flex min-h-10 cursor-not-allowed items-center justify-center rounded-xl bg-surface-2 px-4 text-xs font-bold text-muted">{{ $offer->isOwn ? __('Your offer') : __('Trading paused') }}</span>
                    @endif
                </div>
            </article>
        @empty
            <x-ui.empty-state
                icon="store"
                :title="__('No offers right now')"
                :text="$filtered ? __('Try another amount, network or filter.') : __('Offers appear here when approved merchants publish active ads.')"
            >
                @if ($filtered)
                    <x-slot:action>
                        <button type="button" wire:click="clearFilters" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">{{ __('Clear filters') }}</button>
                    </x-slot:action>
                @endif
            </x-ui.empty-state>
        @endforelse
    </div>

    @if ($offers?->hasPages())
        <nav class="mt-4 flex items-center justify-between gap-3" aria-label="{{ __('Page navigation') }}">
            <button type="button" wire:click="previousPage" @disabled($offers->onFirstPage()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Previous') }}</button>
            <p class="text-sm font-semibold text-muted">{{ __('Page :current of :last', ['current' => $offers->currentPage(), 'last' => $offers->lastPage()]) }}</p>
            <button type="button" wire:click="nextPage" @disabled(! $offers->hasMorePages()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Next') }}</button>
        </nav>
    @endif

    @if ($picker !== '')
        <div class="fixed inset-0 z-[100] min-h-dvh flex items-end justify-center bg-black/55 backdrop-blur-sm sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="p2p-picker-title" x-on:keydown.escape.window="$wire.closePicker()">
            <button type="button" class="absolute inset-0 cursor-default" wire:click="closePicker" aria-label="{{ __('Close selection') }}"></button>
            <section class="relative flex max-h-[88vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 id="p2p-picker-title" class="text-base font-extrabold text-txt">{{ $pickerTitle }}</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ __('Search and choose an option to update the offer list.') }}</p>
                    </div>
                    <button type="button" wire:click="closePicker" class="rounded-lg p-2 text-muted hover:bg-surface-2" aria-label="{{ __('Close selection') }}"><x-lucide-x class="size-5" /></button>
                </header>
                <div class="border-b border-line p-4">
                    <label class="relative block">
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                        <input type="search" wire:model.live.debounce.200ms="pickerSearch" aria-label="{{ __('Search :type', ['type' => $pickerTitle]) }}" placeholder="{{ __('Search') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface-2 pl-9 pr-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    </label>
                </div>
                <div class="max-h-[60vh] flex-1 space-y-1 overflow-y-auto p-3">
                    @if ($picker === 'asset')
                        @if ($assetChoices->isEmpty())
                            <x-ui.empty-state
                                icon="search"
                                :title="filled($pickerSearch) ? __('No matching assets') : __('No active crypto assets')"
                                :text="filled($pickerSearch) ? __('Try a different asset name or symbol.') : __('There are no active crypto assets available right now.')"
                                compact
                            />
                        @else
                            <div class="space-y-1" role="listbox" aria-label="{{ $pickerTitle }}">
                                @foreach ($assetChoices as $assetChoice)
                                    <button type="button" wire:key="p2p-asset-choice-{{ $assetChoice->id }}" wire:click="selectPickerOption('{{ $assetChoice->symbol }}')" role="option" aria-selected="{{ $filters->asset === $assetChoice->symbol ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                        <x-p2p.asset-mark :asset="$assetChoice" size="md" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-extrabold text-txt">{{ $assetChoice->symbol }}</span>
                                            <span class="block truncate text-xs text-muted">{{ $assetChoice->name }}</span>
                                        </span>
                                        @if ($filters->asset === $assetChoice->symbol)
                                            <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($picker === 'fiat')
                        @if ($fiatChoices->isEmpty())
                            <x-ui.empty-state
                                icon="search"
                                :title="filled($pickerSearch) ? __('No matching currencies') : __('No currencies available')"
                                :text="filled($pickerSearch) ? __('Try a different currency code.') : __('There are no eligible currencies available right now.')"
                                compact
                            />
                        @else
                            <div class="space-y-1" role="listbox" aria-label="{{ $pickerTitle }}">
                                @foreach ($fiatChoices as $fiatChoice)
                                    <button type="button" wire:key="p2p-fiat-choice-{{ $fiatChoice->code }}" wire:click="selectPickerOption('{{ $fiatChoice->code }}')" role="option" aria-selected="{{ $filters->fiat === $fiatChoice->code ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                        @if ($fiatChoice->flag_code)
                                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2">
                                                <span class="fi fi-{{ $fiatChoice->flag_code }} text-xl" role="img" aria-label="{{ __(':currency flag', ['currency' => $fiatChoice->code]) }}"></span>
                                            </span>
                                        @else
                                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-xs font-extrabold text-primary">{{ $fiatChoice->glyph ?: $fiatChoice->code }}</span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-extrabold text-txt">{{ $fiatChoice->code }}</span>
                                            <span class="block truncate text-xs text-muted">{{ $fiatChoice->name }}</span>
                                        </span>
                                        @if ($filters->fiat === $fiatChoice->code)
                                            <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($picker === 'network')
                        <div class="space-y-1" role="listbox" aria-label="{{ $pickerTitle }}">
                            <button type="button" wire:click="setNetwork(null)" role="option" aria-selected="{{ $filters->network === null ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-xs font-extrabold text-primary">ALL</span>
                                <span class="flex-1 text-sm font-extrabold text-txt">{{ __('All networks') }}</span>
                                @if ($filters->network === null)
                                    <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            </button>
                            @foreach ($networkChoices as $networkChoice)
                                <button type="button" wire:key="p2p-network-choice-{{ $networkChoice->code }}" wire:click="selectPickerOption('{{ $networkChoice->code }}')" role="option" aria-selected="{{ $filters->network === $networkChoice->code ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-[10px] font-extrabold text-primary">{{ $networkChoice->code }}</span>
                                    <span class="flex-1 text-sm font-extrabold text-txt">{{ $networkChoice->name }}</span>
                                    @if ($filters->network === $networkChoice->code)
                                        <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        @if ($networkChoices->isEmpty())
                            <x-ui.empty-state
                                icon="search"
                                :title="filled($pickerSearch) ? __('No matching networks') : __('No networks available')"
                                :text="filled($pickerSearch) ? __('Try a different network name or code.') : __('There are no active networks available for this asset yet.')"
                                compact
                            />
                        @endif
                    @endif
                </div>
            </section>
        </div>
    @endif

    @if ($buy)
        <div class="fixed inset-0 z-[90] min-h-dvh flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="{{ __('Buy :asset', ['asset' => $buy->asset->symbol]) }}">
            <button type="button" class="absolute inset-0 bg-black/55 backdrop-blur-sm" wire:click="closeBuy" aria-label="{{ __('Close order form') }}"></button>
            <div class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <x-p2p.asset-mark :asset="$buy->asset" size="sm" />
                            <h2 class="text-base font-bold">{{ __('Buy :asset', ['asset' => $buy->asset->symbol]) }}</h2>
                        </div>
                        <p class="mt-0.5 text-xs text-muted">{{ $buy->merchant?->display_name }} · {{ $buy->network->name }}</p>
                    </div>
                    <button type="button" wire:click="closeBuy" class="rounded-lg p-2 text-muted hover:bg-surface-2" aria-label="{{ __('Close') }}"><x-lucide-x class="size-5" /></button>
                </header>

                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <div class="flex items-center justify-between rounded-xl bg-surface-2 p-3.5 text-xs">
                        <span class="text-muted">{{ __('Offer price') }}</span>
                        <span class="font-bold tabular-nums">{{ $buy->fiat_currency }} {{ \App\Support\P2p\P2pAmount::fiat($buy->price, $buyFiatDecimals) }} / {{ $buy->asset->symbol }}</span>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="p2p-amount" class="text-xs font-bold">{{ $amountMode === 'fiat' ? __('I want to spend') : __('I want to receive') }}</label>
                            <button type="button" wire:click="setAmountMode('{{ $amountMode === 'fiat' ? 'qty' : 'fiat' }}')" class="text-[11px] font-bold text-primary hover:underline">
                                {{ $amountMode === 'fiat' ? __('Enter :asset instead', ['asset' => $buy->asset->symbol]) : __('Enter :currency instead', ['currency' => $buy->fiat_currency]) }}
                            </button>
                        </div>
                        <div class="relative">
                            <input id="p2p-amount" type="text" inputmode="decimal" wire:model.live.debounce.400ms="amountIn" maxlength="40" autocomplete="off" placeholder="0.00" class="{{ $field }} py-3 pr-20 text-lg">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-bold text-muted">{{ $amountMode === 'fiat' ? $buy->fiat_currency : $buy->asset->symbol }}</span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-muted">
                            {{ __('Limits') }}: {{ $buy->fiat_currency }} {{ \App\Support\P2p\P2pAmount::fiat($buy->min_fiat_amount, $buyFiatDecimals) }} – {{ $buy->fiat_currency }} {{ \App\Support\P2p\P2pAmount::fiat($buy->max_fiat_amount, $buyFiatDecimals) }}
                        </p>
                    </div>

                    @if ($calculation)
                        <dl class="space-y-2 rounded-xl border border-line p-4 text-xs">
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted">{{ __('You pay from your wallet') }}</dt>
                                <dd class="font-extrabold tabular-nums">{{ $buy->fiat_currency }} {{ \App\Support\P2p\P2pAmount::fiat($calculation['fiat'], $buyFiatDecimals) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted">{{ __('Crypto amount') }}</dt>
                                <dd class="font-extrabold tabular-nums">{{ \App\Support\P2p\P2pAmount::crypto($calculation['quantity'], (int) $buy->asset->decimals) }} {{ $buy->asset->symbol }}</dd>
                            </div>
                        </dl>
                    @endif

                    <div>
                        <label for="p2p-receive-address" class="text-xs font-bold">{{ __('Your :network receiving address', ['network' => $buy->network->name]) }}</label>
                        <input id="p2p-receive-address" type="text" wire:model="receiveAddress" maxlength="128" autocomplete="off" class="{{ $field }}" placeholder="{{ __('Paste your receiving address') }}">
                        @error('receiveAddress')<p class="mt-1 text-xs font-semibold text-danger" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <label class="flex items-start gap-2 text-xs leading-relaxed text-muted">
                        <input type="checkbox" wire:model="confirmedNetwork" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                        <span>{{ __('I checked that this address supports :asset on :network. A wrong-network transfer may be lost.', ['asset' => $buy->asset->symbol, 'network' => $buy->network->name]) }}</span>
                    </label>
                    <label class="flex items-start gap-2 text-xs leading-relaxed text-muted">
                        <input type="checkbox" wire:model="confirmedTerms" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                        <span>{{ __('I understand my wallet balance is restricted for this order, the seller sends crypto directly, and I must verify receipt before confirming.') }}</span>
                    </label>

                    <p class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs leading-relaxed text-muted">
                        {{ __('Greenland does not independently verify this network transfer. Never confirm receipt until the crypto is visible in your wallet.') }}
                    </p>
                    @error('order')
                        <x-ui.alert variant="danger" :title="__('The order could not be placed')">{{ $message }}</x-ui.alert>
                    @enderror
                </div>

                <footer class="border-t border-line p-5">
                    <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover disabled:opacity-50">
                        <span wire:loading.remove wire:target="placeOrder">{{ __('Place order and hold wallet funds') }}</span>
                        <span wire:loading wire:target="placeOrder">{{ __('Placing order...') }}</span>
                    </button>
                </footer>
            </div>
        </div>
    @endif

    <div x-show="safetyOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[110] min-h-dvh flex items-end justify-center sm:items-center sm:p-4" role="presentation">
        <button type="button" x-on:click="safetyOpen = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm" aria-label="{{ __('Close safety guide') }}"></button>
        <section x-show="safetyOpen" x-trap.noscroll="safetyOpen" x-transition role="dialog" aria-modal="true" aria-labelledby="p2p-transfer-safety-title" id="p2p-transfer-safety" class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning/15 text-warning ring-1 ring-warning/20" aria-hidden="true">
                        <x-lucide-shield-alert class="size-5" />
                    </span>
                    <h2 id="p2p-transfer-safety-title" class="text-base font-extrabold text-txt">{{ __($transferNotice['title']) }}</h2>
                </div>
                <button type="button" x-on:click="safetyOpen = false" class="rounded-lg p-2 text-muted transition hover:bg-surface-2 hover:text-txt" aria-label="{{ __('Close safety guide') }}">
                    <x-lucide-x class="size-5" aria-hidden="true" />
                </button>
            </header>
            <div class="flex-1 space-y-5 overflow-y-auto p-5">
                <x-ui.alert variant="warning" icon="shield-alert">
                    {{ __($transferNotice['message'], ['site_name' => $siteName]) }}
                </x-ui.alert>
                <section aria-labelledby="p2p-transfer-checklist-title">
                    <h3 id="p2p-transfer-checklist-title" class="text-sm font-extrabold text-txt">{{ __($transferNotice['checklist_title']) }}</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach (config('p2p.safety') as $tip)
                            <li class="flex items-start gap-3 rounded-xl border border-line bg-surface-2/70 p-3.5">
                                <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary" aria-hidden="true">
                                    <x-lucide-check class="size-4" />
                                </span>
                                <span class="pt-0.5 text-xs leading-relaxed text-muted">{{ __($tip, ['site_name' => $siteName]) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
            <footer class="border-t border-line bg-surface-2 p-4">
                <button type="button" x-on:click="safetyOpen = false" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover sm:w-auto sm:min-w-32">
                    {{ __('Got it') }}
                </button>
            </footer>
        </section>
    </div>
</section>
