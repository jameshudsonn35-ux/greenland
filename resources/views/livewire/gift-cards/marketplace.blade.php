@php
    $siteName = app(\App\Support\SiteHead::class)->siteName();
    $safetyNotice = config('giftcards.market.safety_notice');
    $selectedBrand = $brands->firstWhere('slug', $brandSlug);
    $selectedCurrency = $currencies->firstWhere('code', $cardCurrency);
    $pickerTitle = match ($picker) {
        'brand' => __('Choose a gift-card brand'),
        'currency' => __('Choose a card currency'),
        default => '',
    };
@endphp

<section class="space-y-6" x-data="{ safetyOpen: false }" x-on:keydown.escape.window="safetyOpen = false">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-40 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-10 rounded-full border border-white/10"></div>
                <div class="absolute inset-20 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                    {{ __('Greenland gift card marketplace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __('Gift cards, on your terms') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Compare seller offers, check the region and currency, then pay securely from your Greenland wallet.') }}</p>
            </div>
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('Gift-card marketplace actions') }}">
                <a href="{{ route('giftcards.help') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('How it works') }}</a>
                @auth
                    <a href="{{ route('giftcards.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('My orders') }}</a>
                    <a href="{{ route('giftcards.merchant-offers') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Sell a gift card') }}</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Sign in to trade') }}</a>
                @endauth
                <button type="button" x-on:click="safetyOpen = true" aria-haspopup="dialog" aria-controls="gift-card-market-safety" :aria-expanded="safetyOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-lucide-shield-alert class="size-4" aria-hidden="true" />
                    {{ __($safetyNotice['action_label']) }}
                </button>
            </nav>
        </div>
    </header>

    @unless ($checkoutAvailable)
        <x-ui.alert variant="warning" :title="__('Gift-card checkout is temporarily unavailable')">
            {{ __('You can browse available cards, but new purchases are paused right now.') }}
        </x-ui.alert>
    @endunless

    <div class="grid gap-3 rounded-3xl border border-line bg-surface p-4 shadow-soft sm:grid-cols-2 lg:grid-cols-6 sm:p-5">
        <label class="block lg:col-span-2">
            <span class="text-[11px] font-bold text-muted">{{ __('Search brands') }}</span>
            <input type="search" wire:model.live.debounce.300ms="search" maxlength="80" placeholder="{{ __('Search gift cards') }}" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
        </label>
        <div class="block">
            <span id="gift-card-brand-filter-label" class="text-[11px] font-bold text-muted">{{ __('Brand') }}</span>
            <button type="button" wire:click="openPicker('brand')" aria-labelledby="gift-card-brand-filter-label gift-card-brand-filter-value" aria-haspopup="dialog" aria-controls="gift-card-picker" class="mt-1 flex min-h-11 w-full items-center gap-2 rounded-xl border border-line bg-surface-2 px-3 text-left text-sm text-txt transition hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-surface" aria-hidden="true">
                    @if ($selectedBrand?->display['url'])
                        <img src="{{ $selectedBrand->display['url'] }}" alt="" class="size-6 object-contain" loading="lazy">
                    @else
                        <x-heroicon-o-gift class="size-5 text-muted" aria-hidden="true" />
                    @endif
                </span>
                <span id="gift-card-brand-filter-value" class="min-w-0 flex-1 truncate font-semibold">{{ $selectedBrand?->name ?? __('All brands') }}</span>
                <x-lucide-chevron-down class="size-4 shrink-0 text-muted" aria-hidden="true" />
            </button>
        </div>
        <div class="block">
            <span id="gift-card-currency-filter-label" class="text-[11px] font-bold text-muted">{{ __('Card currency') }}</span>
            <button type="button" wire:click="openPicker('currency')" aria-labelledby="gift-card-currency-filter-label gift-card-currency-filter-value" aria-haspopup="dialog" aria-controls="gift-card-picker" class="mt-1 flex min-h-11 w-full items-center gap-2 rounded-xl border border-line bg-surface-2 px-3 text-left text-sm text-txt transition hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20">
                @if ($selectedCurrency?->flag_code)
                    <span class="fi fi-{{ $selectedCurrency->flag_code }} text-xl" role="img" aria-label="{{ __(':currency flag', ['currency' => $selectedCurrency->code]) }}"></span>
                @else
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-surface text-sm font-extrabold text-primary" aria-hidden="true">{{ $selectedCurrency?->glyph ?: ($cardCurrency ?: 'ALL') }}</span>
                @endif
                <span id="gift-card-currency-filter-value" class="min-w-0 flex-1 truncate font-semibold">{{ $cardCurrency ?: __('Any currency') }}</span>
                <x-lucide-chevron-down class="size-4 shrink-0 text-muted" aria-hidden="true" />
            </button>
        </div>
        <label class="block">
            <span class="text-[11px] font-bold text-muted">{{ __('Card format') }}</span>
            <select wire:model.live="cardType" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                <option value="">{{ __('Any format') }}</option>
                <option value="ecode">{{ __('E-code') }}</option>
                <option value="digital">{{ __('Digital card') }}</option>
                <option value="physical">{{ __('Physical card') }}</option>
            </select>
        </label>
        <label class="block">
            <span class="text-[11px] font-bold text-muted">{{ __('Sort by') }}</span>
            <select wire:model.live="sort" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                <option value="newest">{{ __('Recently added') }}</option>
                <option value="rate">{{ __('Lowest rate') }}</option>
                <option value="popular">{{ __('Most completed') }}</option>
            </select>
        </label>
    </div>

    @if ($picker !== '')
        <div class="fixed inset-0 z-[100] flex min-h-dvh items-end justify-center bg-black/55 backdrop-blur-sm sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="gift-card-picker-title" id="gift-card-picker" x-on:keydown.escape.window="$wire.closePicker()">
            <button type="button" class="absolute inset-0 cursor-default" wire:click="closePicker" aria-label="{{ __('Close selection') }}"></button>
            <section class="relative flex max-h-[88vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 id="gift-card-picker-title" class="text-base font-extrabold text-txt">{{ $pickerTitle }}</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ __('Search and choose an option to update the offer list.') }}</p>
                    </div>
                    <button type="button" wire:click="closePicker" class="rounded-lg p-2 text-muted transition hover:bg-surface-2 hover:text-txt" aria-label="{{ __('Close selection') }}">
                        <x-lucide-x class="size-5" aria-hidden="true" />
                    </button>
                </header>
                <div class="border-b border-line p-4">
                    <label class="relative block">
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                        <input type="search" wire:model.live.debounce.200ms="pickerSearch" maxlength="80" aria-label="{{ __('Search :type', ['type' => $pickerTitle]) }}" placeholder="{{ __('Search') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface-2 pl-9 pr-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    </label>
                </div>
                <div class="max-h-[60vh] flex-1 space-y-1 overflow-y-auto p-3">
                    @if ($picker === 'brand')
                        <div class="space-y-1" role="listbox" aria-label="{{ $pickerTitle }}">
                            <button type="button" wire:click="selectPickerOption('')" role="option" aria-selected="{{ $brandSlug === '' ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-primary"><x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" /></span>
                                <span class="flex-1 text-sm font-extrabold text-txt">{{ __('All brands') }}</span>
                                @if ($brandSlug === '')
                                    <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            </button>
                            @forelse ($brandChoices as $brandChoice)
                                <button type="button" wire:key="gift-card-brand-choice-{{ $brandChoice->id }}" wire:click="selectPickerOption('{{ $brandChoice->slug }}')" role="option" aria-selected="{{ $brandSlug === $brandChoice->slug ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2">
                                        @if ($brandChoice->display['url'])
                                            <img src="{{ $brandChoice->display['url'] }}" alt="" class="size-7 object-contain" loading="lazy">
                                        @else
                                            <x-heroicon-o-gift class="size-5 text-muted" aria-hidden="true" />
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1 truncate text-sm font-extrabold text-txt">{{ $brandChoice->name }}</span>
                                    @if ($brandSlug === $brandChoice->slug)
                                        <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                    @endif
                                </button>
                            @empty
                                <p class="px-3 py-8 text-center text-sm text-muted">{{ __('No matching gift-card brands.') }}</p>
                            @endforelse
                        </div>
                    @elseif ($picker === 'currency')
                        <div class="space-y-1" role="listbox" aria-label="{{ $pickerTitle }}">
                            <button type="button" wire:click="selectPickerOption('')" role="option" aria-selected="{{ $cardCurrency === '' ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-xs font-extrabold text-primary">ALL</span>
                                <span class="flex-1 text-sm font-extrabold text-txt">{{ __('Any currency') }}</span>
                                @if ($cardCurrency === '')
                                    <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            </button>
                            @forelse ($currencyChoices as $currencyChoice)
                                <button type="button" wire:key="gift-card-currency-choice-{{ $currencyChoice->code }}" wire:click="selectPickerOption('{{ $currencyChoice->code }}')" role="option" aria-selected="{{ $cardCurrency === $currencyChoice->code ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition hover:bg-surface-2 aria-selected:bg-primary-soft">
                                    @if ($currencyChoice->flag_code)
                                        <span class="fi fi-{{ $currencyChoice->flag_code }} text-xl" role="img" aria-label="{{ __(':currency flag', ['currency' => $currencyChoice->code]) }}"></span>
                                    @else
                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-xl" aria-hidden="true">{{ $currencyChoice->glyph ?: $currencyChoice->code }}</span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-extrabold text-txt">{{ $currencyChoice->code }}</span>
                                        <span class="block truncate text-xs text-muted">{{ $currencyChoice->name }}</span>
                                    </span>
                                    @if ($cardCurrency === $currencyChoice->code)
                                        <x-lucide-check class="size-4 text-primary" aria-hidden="true" />
                                    @endif
                                </button>
                            @empty
                                <p class="px-3 py-8 text-center text-sm text-muted">{{ __('No matching card currencies.') }}</p>
                            @endforelse
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" wire:loading.class="opacity-60" wire:target="search,brandSlug,cardCurrency,cardType,sort,gotoPage,nextPage,previousPage">
        @forelse ($offers as $offer)
            @php
                $available = \App\Support\Marketplace\MoneyFormatter::format($offer->available_amount, $offer->card_currency);
                $availableAmount = \App\Support\Marketplace\MoneyMath::decimal($offer->available_amount);
                $maxAmount = $offer->max_amount !== null
                    ? \App\Support\Marketplace\MoneyMath::decimal($offer->max_amount)
                    : $availableAmount;
                $maxAmount = $maxAmount->isGreaterThan($availableAmount) ? $availableAmount : $maxAmount;
                $max = \App\Support\Marketplace\MoneyFormatter::format($maxAmount, $offer->card_currency);
            @endphp
            <article wire:key="gift-card-offer-{{ $offer->id }}" class="group flex flex-col overflow-hidden rounded-3xl border border-line bg-surface shadow-soft transition duration-300 hover:-translate-y-1 hover:border-primary/40">
                <div class="relative overflow-hidden bg-gradient-to-br from-primary-soft via-surface-2 to-surface px-5 pb-5 pt-5">
                    <div class="absolute -right-8 -top-10 size-36 rounded-full bg-primary/10 blur-2xl" aria-hidden="true"></div>
                    <div class="relative flex items-start gap-3">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl border border-line bg-surface shadow-soft">
                            @if ($offer->brand->display['url'])
                                <img src="{{ $offer->brand->display['url'] }}" alt="{{ $offer->brand->display['alt'] }}" class="size-9 object-contain" loading="lazy">
                            @else
                                <x-heroicon-o-gift class="size-7 text-muted" aria-hidden="true" />
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-extrabold text-txt">{{ $offer->brand->name }}</h2>
                            <p class="mt-1 text-xs font-semibold text-muted">
                                {{ $offer->card_type->label() }} <span aria-hidden="true">·</span>
                                <span class="font-bold text-txt">{{ $offer->card_currency }}</span>
                                @if ($offer->card_region)
                                    <span aria-hidden="true">·</span> {{ $offer->card_region }}
                                @endif
                            </p>
                        </div>
                        @if ($offer->requires_verified_counterparty)
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-warning/10 px-2 py-1 text-[10px] font-extrabold text-warning ring-1 ring-warning/20">
                                <x-heroicon-o-shield-check class="size-3.5" aria-hidden="true" />
                                {{ __('Verified') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <div class="rounded-2xl border border-primary/15 bg-primary/5 p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Seller rate') }}</div>
                        <div class="mt-1 flex items-baseline justify-between gap-3">
                            <span class="text-2xl font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($offer->rate, $offer->pay_currency) }}</span>
                            <span class="text-[11px] font-semibold text-muted">{{ __('per :currency', ['currency' => $offer->card_currency]) }}</span>
                        </div>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-surface-2 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Available') }}</dt>
                            <dd class="mt-1 truncate text-sm font-extrabold tabular-nums text-txt">{{ $available }}</dd>
                        </div>
                        <div class="rounded-xl bg-surface-2 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Per order') }}</dt>
                            <dd class="mt-1 truncate text-sm font-extrabold tabular-nums text-txt">
                                {{ \App\Support\Marketplace\MoneyFormatter::format($offer->min_amount, $offer->card_currency) }} – {{ $max }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex items-center justify-between gap-3 border-y border-line py-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <x-ui.avatar :name="$offer->seller->name" :src="$offer->seller->avatar" size="sm" />
                            <div class="min-w-0">
                                <div class="truncate text-xs font-bold text-txt">{{ $offer->seller->name }}</div>
                                <div class="mt-0.5 text-[11px] text-muted">{{ trans_choice(':count completed order|:count completed orders', $offer->completed_orders_count, ['count' => number_format($offer->completed_orders_count)]) }}</div>
                            </div>
                        </div>
                        <span class="rounded-full bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-muted">{{ $offer->pay_currency }}</span>
                    </div>

                    @if ($offer->terms)
                        <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-muted">{{ $offer->terms }}</p>
                    @endif

                    <div class="mt-auto pt-4">
                        @auth
                            <button type="button" wire:click="openBuy('{{ $offer->public_id }}')" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground shadow-soft transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                {{ __('Buy gift card') }}
                                <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground shadow-soft transition hover:bg-primary-hover">
                                {{ __('Sign in to buy') }}
                                <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        @endauth
                    </div>
                </div>
            </article>
        @empty
            <x-ui.empty-state
                icon="gift"
                :title="__('No gift-card offers found')"
                :text="__('Try another search or check back later for new offers.')"
                class="sm:col-span-2 xl:col-span-3"
            />
        @endforelse
    </div>

    <div>{{ $offers->links() }}</div>

    @if ($selectedOffer)
        @php
            $purchaseMax = \App\Support\Marketplace\MoneyMath::decimal($selectedOffer->max_amount ?? $selectedOffer->available_amount);
            $selectedAvailable = \App\Support\Marketplace\MoneyMath::decimal($selectedOffer->available_amount);
            $purchaseMax = $purchaseMax->isGreaterThan($selectedAvailable) ? $selectedAvailable : $purchaseMax;
        @endphp
        <div class="fixed inset-0 z-[95] flex min-h-dvh items-end justify-center sm:items-center sm:p-4" x-data x-trap.noscroll.inert="true" x-on:keydown.escape.window="$wire.closeBuy()" role="dialog" aria-modal="true" aria-labelledby="gift-card-buy-title">
            <button type="button" class="absolute inset-0 bg-black/55 backdrop-blur-sm" x-on:click="$wire.closeBuy()" aria-label="{{ __('Close purchase dialog') }}"></button>
            <div class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
                <header class="flex shrink-0 items-center justify-between gap-4 border-b border-line px-5 py-4">
                    <div class="min-w-0">
                        <h2 id="gift-card-buy-title" class="text-base font-extrabold text-txt">{{ __('Confirm your purchase') }}</h2>
                        <p class="mt-0.5 text-[11px] text-muted">{{ __('Review the amount and total before you pay') }}</p>
                    </div>
                    <button type="button" wire:click="closeBuy" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </button>
                </header>

                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5">
                    <div class="flex items-center gap-3 border-b border-line pb-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-line bg-surface-2">
                            @if ($selectedOffer->brand->display['url'])
                                <img src="{{ $selectedOffer->brand->display['url'] }}" alt="" class="size-8 object-contain">
                            @else
                                <x-heroicon-o-gift class="size-6 text-muted" aria-hidden="true" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-extrabold text-txt">{{ $selectedOffer->brand->name }} {{ __('gift card') }}</h3>
                            <p class="mt-0.5 text-[11px] text-muted">{{ $selectedOffer->card_currency }} · {{ $selectedOffer->card_type->label() }} · {{ $selectedOffer->pay_currency }}</p>
                        </div>
                    </div>

                    @if ($selectedOffer->requires_verified_counterparty)
                        <x-ui.alert variant="warning">{{ __('This seller accepts verified buyers only. Your verification will be checked when you place the order.') }}</x-ui.alert>
                    @endif

                    <label class="block">
                        <span class="mb-2 block text-xs font-bold text-txt">{{ __('Card amount') }}</span>
                        <div class="flex items-center rounded-xl border border-line bg-surface px-4 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                            <span class="shrink-0 text-sm font-bold text-muted">{{ $selectedOffer->card_currency }}</span>
                            <input type="text" inputmode="decimal" autocomplete="off" maxlength="40" wire:model.live.debounce.300ms="purchaseAmount" class="min-h-12 w-full bg-transparent pl-3 text-lg font-extrabold tabular-nums text-txt outline-none" aria-label="{{ __('Card amount') }}">
                        </div>
                        <span class="mt-1 block text-[11px] text-muted">{{ __('Min :min · Max :max', [
                            'min' => \App\Support\Marketplace\MoneyFormatter::format($selectedOffer->min_amount, $selectedOffer->card_currency),
                            'max' => \App\Support\Marketplace\MoneyFormatter::format($purchaseMax, $selectedOffer->card_currency),
                        ]) }}</span>
                        @error('purchaseAmount')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                    </label>

                    @if ($quote)
                        <dl class="space-y-2 rounded-xl border border-line p-4 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Card value') }}</dt><dd class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote['card_amount'], $selectedOffer->card_currency) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Seller price') }}</dt><dd class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote['subtotal'], $selectedOffer->pay_currency) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Platform fee (:percent%)', ['percent' => rtrim(rtrim($quote['fee_percent'], '0'), '.')]) }}</dt><dd class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote['fee'], $selectedOffer->pay_currency) }}</dd></div>
                            <div class="h-px bg-line"></div>
                            <div class="flex justify-between gap-3"><dt class="text-sm font-extrabold text-txt">{{ __('You pay') }}</dt><dd class="text-base font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote['total'], $selectedOffer->pay_currency) }}</dd></div>
                        </dl>
                    @endif

                    @if ($selectedOffer->terms)
                        <div class="rounded-xl bg-surface-2 p-3.5">
                            <h3 class="text-xs font-bold text-txt">{{ __('Seller terms') }}</h3>
                            <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-muted">{{ $selectedOffer->terms }}</p>
                        </div>
                    @endif
                    <x-ui.alert variant="brand">{{ __('Payment is held securely until you confirm the delivered card. Check the region and redemption rules before confirming.') }}</x-ui.alert>
                </div>

                <footer class="border-t border-line bg-surface-2 p-4">
                    <button type="button" wire:click="purchase" wire:loading.attr="disabled" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:opacity-50">
                        <span wire:loading.remove wire:target="purchase">{{ __('Place secure order') }}</span>
                        <span wire:loading wire:target="purchase">{{ __('Processing…') }}</span>
                    </button>
                </footer>
            </div>
        </div>
    @endif

    <div x-show="safetyOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[110] flex items-end justify-center sm:items-center sm:p-4" role="presentation">
        <button type="button" x-on:click="safetyOpen = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm" aria-label="{{ __('Close safety guide') }}"></button>
        <section x-show="safetyOpen" x-trap.noscroll="safetyOpen" x-transition role="dialog" aria-modal="true" aria-labelledby="gift-card-market-safety-title" id="gift-card-market-safety" class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning/15 text-warning ring-1 ring-warning/20" aria-hidden="true">
                        <x-lucide-shield-alert class="size-5" />
                    </span>
                    <h2 id="gift-card-market-safety-title" class="text-base font-extrabold text-txt">{{ __($safetyNotice['title']) }}</h2>
                </div>
                <button type="button" x-on:click="safetyOpen = false" class="rounded-lg p-2 text-muted transition hover:bg-surface-2 hover:text-txt" aria-label="{{ __('Close safety guide') }}">
                    <x-lucide-x class="size-5" aria-hidden="true" />
                </button>
            </header>
            <div class="flex-1 space-y-5 overflow-y-auto p-5">
                <x-ui.alert variant="warning" icon="shield-alert">
                    {{ __($safetyNotice['message'], ['site_name' => $siteName]) }}
                </x-ui.alert>
                <section aria-labelledby="gift-card-market-safety-checklist-title">
                    <h3 id="gift-card-market-safety-checklist-title" class="text-sm font-extrabold text-txt">{{ __($safetyNotice['checklist_title']) }}</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach (config('giftcards.safety') as $tip)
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
