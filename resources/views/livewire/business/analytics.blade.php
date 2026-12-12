<div class="space-y-6 lg:space-y-8">
    <header class="relative isolate overflow-hidden rounded-3xl border border-line bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute -right-20 -top-28 size-80 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.chart-bar class="size-3.5" />
                    {{ __('Business workspace') }}
                </span>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('Business analytics') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Follow completed marketplace sales, order activity, listing reach, customer feedback, and your other selling channels.') }}
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <label class="grid gap-1.5 text-xs font-bold text-white/90">
                    <span>{{ __('Date range') }}</span>
                    <select wire:model.live="period" class="h-11 min-w-36 rounded-xl border border-white/20 bg-white/10 px-3 text-xs font-extrabold text-white outline-none focus:border-white/60 focus:ring-2 focus:ring-white/20 [&>option]:bg-surface [&>option]:text-txt">
                        <option value="7">{{ __('Last 7 days') }}</option>
                        <option value="30">{{ __('Last 30 days') }}</option>
                        <option value="90">{{ __('Last 90 days') }}</option>
                    </select>
                </label>

                @if ($availableCurrencies->isNotEmpty())
                    <label class="grid gap-1.5 text-xs font-bold text-white/90">
                        <span>{{ __('Sales currency') }}</span>
                        <select wire:model.live="currency" class="h-11 min-w-28 rounded-xl border border-white/20 bg-white/10 px-3 text-xs font-extrabold text-white outline-none focus:border-white/60 focus:ring-2 focus:ring-white/20 [&>option]:bg-surface [&>option]:text-txt">
                            @foreach ($availableCurrencies as $availableCurrency)
                                <option wire:key="analytics-currency-{{ $availableCurrency }}" value="{{ $availableCurrency }}">{{ $availableCurrency }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>
        </div>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Sales overview') }}">
        <article class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 place-items-center rounded-xl bg-success-soft text-success-ink"><flux:icon.wallet class="size-5" /></span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Net earnings') }}</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">
                {{ $currency !== '' ? \App\Support\Marketplace\MoneyFormatter::format($netRevenue, $currency) : '—' }}
            </p>
            <p class="mt-1 text-xs text-muted">{{ __('From completed marketplace orders') }}</p>
            <p class="mt-2 text-[11px] font-bold {{ $revenueChange === null ? 'text-muted' : ($revenueChange >= 0 ? 'text-success-ink' : 'text-danger-ink') }}">
                @if ($revenueChange === null)
                    {{ __('No previous-period baseline') }}
                @else
                    {{ $revenueChange >= 0 ? '+' : '' }}{{ number_format($revenueChange, 1) }}% {{ __('vs previous period') }}
                @endif
            </p>
        </article>

        <article class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.check-badge class="size-5" /></span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Completed orders') }}</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($completedOrderCount) }}</p>
            <p class="mt-1 text-xs text-muted">{{ __('Completed within the selected period') }}</p>
        </article>

        <article class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 place-items-center rounded-xl bg-info-soft text-info-ink"><flux:icon.clipboard-document-list class="size-5" /></span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Orders placed') }}</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($ordersPlaced) }}</p>
            <p class="mt-1 text-xs text-muted">{{ __('Marketplace orders, excluding unpaid checkouts') }}</p>
        </article>

        <article class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 place-items-center rounded-xl bg-warning-soft text-warning-ink"><flux:icon.credit-card class="size-5" /></span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Average order value') }}</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">
                {{ $currency !== '' ? \App\Support\Marketplace\MoneyFormatter::format($averageOrderValue, $currency) : '—' }}
            </p>
            <p class="mt-1 text-xs text-muted">{{ __('Average gross value of completed orders') }}</p>
        </article>
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(17rem,0.8fr)]">
        <section class="min-w-0 rounded-2xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="analytics-sales-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="analytics-sales-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Sales over time') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Seller earnings from completed marketplace orders in :currency.', ['currency' => $currency !== '' ? $currency : __('your selected currency')]) }}</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-soft px-2.5 py-1.5 text-[10px] font-bold text-primary">
                    <span class="size-2 rounded-full bg-primary" aria-hidden="true"></span>
                    {{ __('Net earnings') }}
                </span>
            </div>

            @if ($completedOrderCount === 0)
                <div class="mt-5 flex min-h-44 flex-col items-center justify-center rounded-xl border border-dashed border-line bg-surface-2/50 px-4 text-center">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.chart-bar class="size-5" /></span>
                    <p class="mt-3 text-sm font-bold text-txt">{{ __('No completed sales in this period') }}</p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-muted">{{ __('Your sales trend will appear here after marketplace orders are completed.') }}</p>
                </div>
            @else
                <div class="mt-6 grid h-48 items-end gap-1.5 sm:h-56" style="grid-template-columns: repeat({{ count($trend) }}, minmax(0, 1fr));" role="img" aria-label="{{ __('Net earnings trend for the selected period') }}">
                    @foreach ($trend as $point)
                        @php
                            $barHeight = $point['seller_net'] > 0
                                ? max(7, (int) round(($point['seller_net'] / $trendPeak) * 100))
                                : 3;
                            $tooltipAmount = $currency !== '' ? \App\Support\Marketplace\MoneyFormatter::format($point['seller_net'], $currency) : '—';
                        @endphp
                        <div wire:key="sales-trend-{{ $loop->index }}" class="flex h-full min-w-0 items-end justify-center">
                            <span
                                title="{{ $point['label'] }} · {{ $tooltipAmount }} · {{ trans_choice(':count order|:count orders', $point['order_count'], ['count' => $point['order_count']]) }}"
                                aria-hidden="true"
                                class="w-full max-w-5 rounded-t-md bg-gradient-to-t from-primary to-emerald-400/80 transition hover:brightness-110"
                                style="height: {{ $barHeight }}%"></span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[10px] font-semibold text-muted">
                    <span>{{ $periodStart->format('M j') }}</span>
                    <span>{{ __('Net earnings') }} · {{ $currency ?: '—' }}</span>
                    <span>{{ $periodEnd->format('M j') }}</span>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="analytics-orders-title">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="analytics-orders-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Order activity') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Marketplace orders placed during this period.') }}</p>
                </div>
                <a href="{{ route('seller.orders.index') }}" wire:navigate class="shrink-0 text-xs font-bold text-primary hover:underline">{{ __('View orders') }}</a>
            </div>

            @if ($statusCounts->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-line bg-surface-2/50 px-4 py-8 text-center">
                    <flux:icon.clipboard-document-list class="mx-auto size-7 text-muted" />
                    <p class="mt-2 text-xs font-bold text-txt">{{ __('No marketplace orders yet') }}</p>
                </div>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($statusCounts->sortDesc() as $status => $count)
                        @php
                            $statusLabel = __(ucfirst(str_replace('_', ' ', $status)));
                            $statusTone = match ($status) {
                                'completed', 'delivered' => 'bg-success',
                                'disputed', 'overdue', 'refund_pending', 'cancellation_requested' => 'bg-danger',
                                'canceled', 'refunded' => 'bg-muted',
                                default => 'bg-primary',
                            };
                            $statusWidth = $ordersPlaced > 0 ? max(4, (int) round(($count / $ordersPlaced) * 100)) : 0;
                        @endphp
                        <li wire:key="order-status-{{ $status }}">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                                <span class="font-semibold text-txt">{{ $statusLabel }}</span>
                                <span class="font-extrabold tabular-nums text-muted">{{ number_format($count) }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-surface-2">
                                <span class="block h-full rounded-full {{ $statusTone }}" style="width: {{ $statusWidth }}%"></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Storefront performance') }}">
        <article class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.shopping-bag class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Active listings') }}</p>
                <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">{{ number_format($activeListingCount) }}</p>
                <p class="text-[10px] text-muted">{{ trans_choice(':count total listing|:count total listings', $totalListingCount, ['count' => $totalListingCount]) }}</p>
            </div>
        </article>

        <article class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-info-soft text-info-ink"><flux:icon.eye class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Listing views') }}</p>
                <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">{{ number_format($listingViews) }}</p>
                <p class="text-[10px] text-muted">{{ __('All time across your business listings') }}</p>
            </div>
        </article>

        <article class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink"><flux:icon.star class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Customer rating') }}</p>
                <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">
                    @if ($reviewCount > 0)
                        {{ number_format($averageRating, 1) }} <span class="text-sm text-warning-ink">★</span>
                    @else
                        —
                    @endif
                </p>
                <p class="text-[10px] text-muted">{{ trans_choice(':count review in this period|:count reviews in this period', $reviewCount, ['count' => $reviewCount]) }}</p>
            </div>
        </article>

        <article class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success-soft text-success-ink"><flux:icon.users class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Store followers') }}</p>
                <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">{{ number_format($followerCount) }}</p>
                <p class="text-[10px] text-muted">{{ trans_choice(':count new follower|:count new followers', $newFollowers, ['count' => $newFollowers]) }}</p>
            </div>
        </article>
    </section>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-line bg-surface shadow-soft" aria-labelledby="analytics-products-title">
            <div class="flex items-end justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
                <div>
                    <h2 id="analytics-products-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Top business listings') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('All-time sales and views help you spot listings to improve.') }}</p>
                </div>
                <a href="{{ route('seller.products.index') }}" wire:navigate class="shrink-0 text-xs font-bold text-primary hover:underline">{{ __('Manage listings') }}</a>
            </div>

            @if ($topProducts->isEmpty())
                <div class="px-5 py-10 text-center">
                    <span class="mx-auto grid size-11 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.shopping-bag class="size-5" /></span>
                    <p class="mt-3 text-sm font-bold text-txt">{{ __('No business listings yet') }}</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Your product performance will appear here once you add listings.') }}</p>
                    <a href="{{ route('seller.products.index') }}" wire:navigate class="mt-4 inline-flex min-h-9 items-center rounded-lg bg-primary px-3 text-xs font-extrabold text-primary-foreground">{{ __('Add a listing') }}</a>
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($topProducts as $product)
                        <li wire:key="analytics-product-{{ $product->getKey() }}">
                            <a href="{{ route('seller.products.index') }}" wire:navigate class="group flex items-center gap-3 px-4 py-3.5 transition hover:bg-surface-2/60 sm:px-5">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary"><flux:icon.cube class="size-4" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-txt group-hover:text-primary">{{ $product->title }}</span>
                                    <span class="mt-0.5 block text-[10px] text-muted">
                                        {{ trans_choice(':count sale|:count sales', $product->sales_count, ['count' => $product->sales_count]) }}
                                        <span aria-hidden="true">·</span>
                                        {{ trans_choice(':count view|:count views', $product->views_count, ['count' => $product->views_count]) }}
                                    </span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="block text-xs font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($product->price, $product->currency_code) }}</span>
                                    <span class="mt-1 block text-[10px] font-semibold text-muted">{{ __(ucfirst(str_replace('_', ' ', $product->status))) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0 rounded-2xl border border-line bg-surface shadow-soft" aria-labelledby="analytics-stories-title">
            <div class="flex items-end justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
                <div>
                    <h2 id="analytics-stories-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Stories and promotions') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Reach from stories published during the selected period.') }}</p>
                </div>
                <a href="{{ route('seller.stories.index') }}" wire:navigate class="shrink-0 text-xs font-bold text-primary hover:underline">{{ __('Manage stories') }}</a>
            </div>

            <div class="grid grid-cols-2 gap-3 p-4 sm:px-5">
                <div class="rounded-xl bg-primary-soft p-3.5">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ __('Stories published') }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">{{ number_format($storyCount) }}</p>
                </div>
                <div class="rounded-xl bg-info-soft p-3.5">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-info-ink">{{ __('Story views') }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums text-txt">{{ number_format($storyViews) }}</p>
                </div>
            </div>

            @if ($topStories->isEmpty())
                <div class="px-5 pb-5 text-center">
                    <p class="text-xs text-muted">{{ __('No stories were published in this period.') }}</p>
                </div>
            @else
                <ul class="divide-y divide-line border-t border-line">
                    @foreach ($topStories as $story)
                        <li wire:key="analytics-story-{{ $story->getKey() }}" class="flex items-center gap-3 px-4 py-3 sm:px-5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-warning-soft text-warning-ink"><flux:icon.megaphone class="size-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-bold text-txt">{{ $story->caption ?: __('Store update') }}</span>
                                <span class="mt-0.5 block text-[10px] text-muted">{{ $story->published_at?->format('M j') }}</span>
                            </span>
                            <span class="inline-flex shrink-0 items-center gap-1 text-xs font-extrabold tabular-nums text-muted"><flux:icon.eye class="size-3.5" /> {{ number_format($story->period_views_count) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section aria-labelledby="analytics-channels-title">
        <div class="mb-3">
            <h2 id="analytics-channels-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Other selling channels') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Channel activity is shown separately from marketplace earnings.') }}</p>
        </div>
        <div class="grid gap-3 md:grid-cols-2">
            <a href="{{ route('merchant.p2p.ads') }}" wire:navigate class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-info-soft text-info-ink"><flux:icon.arrows-right-left class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-extrabold text-txt group-hover:text-primary">{{ __('P2P trading') }}</span>
                        <span class="mt-1 block text-xs text-muted">{{ __('Completed trades and fiat volume in original currencies.') }}</span>
                    </span>
                    <flux:icon.arrow-right class="size-4 shrink-0 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-line pt-3">
                    <span><span class="block text-lg font-extrabold tabular-nums text-txt">{{ number_format($p2pTradeCount) }}</span><span class="mt-1 block text-[10px] text-muted">{{ __('Completed trades') }}</span></span>
                    <span><span class="block text-lg font-extrabold tabular-nums text-txt">{{ number_format($p2pAdCount) }}</span><span class="mt-1 block text-[10px] text-muted">{{ __('Active ads') }}</span></span>
                </div>
                @if ($p2pTradeVolumes->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2 border-t border-line pt-3">
                        @foreach ($p2pTradeVolumes as $tradeVolume)
                            <span wire:key="analytics-p2p-volume-{{ $tradeVolume->fiat_currency }}" class="rounded-lg bg-surface-2 px-2.5 py-1.5 text-[10px] font-bold text-txt">
                                {{ __('Fiat volume') }} · {{ \App\Support\Marketplace\MoneyFormatter::format($tradeVolume->fiat_volume, $tradeVolume->fiat_currency) }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </a>

            <a href="{{ route('seller.giftcards.profile') }}" wire:navigate class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink"><flux:icon.gift class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-extrabold text-txt group-hover:text-primary">{{ __('Gift-card selling') }}</span>
                        <span class="mt-1 block text-xs text-muted">{{ __('Earnings are split by each order’s original currency.') }}</span>
                    </span>
                    <flux:icon.arrow-right class="size-4 shrink-0 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-line pt-3">
                    <span><span class="block text-lg font-extrabold tabular-nums text-txt">{{ number_format($giftCardOrderCount) }}</span><span class="mt-1 block text-[10px] text-muted">{{ __('Completed orders') }}</span></span>
                    <span><span class="block text-lg font-extrabold tabular-nums text-txt">{{ number_format($giftCardOfferCount) }}</span><span class="mt-1 block text-[10px] text-muted">{{ __('Active offers') }}</span></span>
                    <span><span class="block text-lg font-extrabold tabular-nums text-txt">{{ number_format($giftCardOfferViews) }}</span><span class="mt-1 block text-[10px] text-muted">{{ __('Offer views') }}</span></span>
                </div>
                @if ($giftCardRevenueByCurrency->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2 border-t border-line pt-3">
                        @foreach ($giftCardRevenueByCurrency as $giftCardRevenue)
                            <span wire:key="analytics-gift-card-revenue-{{ $giftCardRevenue->currency_code }}" class="rounded-lg bg-surface-2 px-2.5 py-1.5 text-[10px] font-bold text-txt">
                                {{ __('Net earnings') }} · {{ \App\Support\Marketplace\MoneyFormatter::format($giftCardRevenue->seller_net, $giftCardRevenue->currency_code) }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </a>
        </div>
    </section>

    <section class="min-w-0 rounded-2xl border border-line bg-surface shadow-soft" aria-labelledby="analytics-recent-orders-title">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
            <div>
                <h2 id="analytics-recent-orders-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Recent marketplace orders') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Orders placed during the selected period.') }}</p>
            </div>
            <a href="{{ route('seller.orders.index') }}" wire:navigate class="text-xs font-bold text-primary hover:underline">{{ __('View all orders') }}</a>
        </div>

        @if ($recentOrders->isEmpty())
            <div class="px-5 py-9 text-center">
                <span class="mx-auto grid size-11 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.clipboard-document-list class="size-5" /></span>
                <p class="mt-3 text-sm font-bold text-txt">{{ __('No orders in this period') }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('Your marketplace orders will appear here when customers place them.') }}</p>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach ($recentOrders as $order)
                    @php
                        $statusTone = match ($order->status->value) {
                            'completed', 'delivered' => 'bg-success-soft text-success-ink',
                            'disputed', 'overdue' => 'bg-danger-soft text-danger-ink',
                            'refunded', 'partially_refunded' => 'bg-info-soft text-info-ink',
                            default => 'bg-surface-2 text-muted',
                        };
                    @endphp
                    <li wire:key="analytics-order-{{ $order->getKey() }}">
                        <a href="{{ route('seller.orders.show', ['uuid' => $order->uuid]) }}" wire:navigate class="flex items-center gap-3 px-4 py-3.5 transition hover:bg-surface-2/60 sm:px-5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary"><flux:icon.cube class="size-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-bold text-txt">{{ __('Order #:number', ['number' => $order->order_number]) }}</span>
                                <span class="mt-0.5 block truncate text-[10px] text-muted">{{ $order->buyer?->name ?? __('Customer') }} · {{ $order->created_at?->diffForHumans() }}</span>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="block text-xs font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $order->currency_code) }}</span>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusTone }}">{{ __(ucfirst(str_replace('_', ' ', $order->status->value))) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
