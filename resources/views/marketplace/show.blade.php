<x-marketplace.shell :title="$listing->title">

    {{-- Breadcrumb --}}
    <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
        <a href="{{ route('marketplace.index') }}" class="hover:text-primary-ink">{{ __('Marketplace') }}</a>
        @if ($parent)
            <flux:icon.chevron-right variant="micro" class="size-3 opacity-60" />
            <a href="{{ route('marketplace.index', ['category' => $parent->slug]) }}" class="hover:text-primary-ink">{{ $parent->name }}</a>
        @endif
        <flux:icon.chevron-right variant="micro" class="size-3 opacity-60" />
        <a href="{{ route('marketplace.index', ['category' => $listing->categorySlug]) }}" class="hover:text-primary-ink">{{ $listing->categoryName }}</a>
        <flux:icon.chevron-right variant="micro" class="size-3 opacity-60" />
        <span class="max-w-60 truncate font-bold text-txt" aria-current="page">{{ $listing->title }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-8">
        <div class="min-w-0 space-y-6">

            <section class="space-y-5 rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                {{-- Gallery --}}
                @if ($gallery !== [])
                    <div x-data="{ i: 0, n: {{ count($gallery) }} }" x-on:keydown.arrow-left.prevent="i = (i - 1 + n) % n" x-on:keydown.arrow-right.prevent="i = (i + 1) % n" class="space-y-3" role="group" aria-label="{{ __('Listing images') }}">
                        <div class="relative aspect-[16/9] overflow-hidden rounded-2xl border border-line bg-surface-2">
                            @foreach ($gallery as $n => $image)
                                <img x-show="i === {{ $n }}" @if ($n > 0) x-cloak @endif src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="{{ $n === 0 ? 'eager' : 'lazy' }}" decoding="async" class="size-full object-cover">
                            @endforeach
                        </div>
                        @if (count($gallery) > 1)
                            <div class="no-scrollbar flex gap-2 overflow-x-auto">
                                @foreach ($gallery as $n => $image)
                                    <button type="button" x-on:click="i = {{ $n }}" x-bind:class="i === {{ $n }} ? 'border-primary' : 'border-line opacity-70'" aria-label="{{ __('Show image :n', ['n' => $n + 1]) }}" class="size-16 shrink-0 overflow-hidden rounded-xl border-2">
                                        <img src="{{ $image['url'] }}" alt="" loading="lazy" class="size-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-surface-2 px-2.5 py-1 text-[0.7rem] font-bold text-muted">{{ $listing->categoryName }}</span>
                        @if ($listing->platform)<span class="rounded-full bg-primary-soft px-2.5 py-1 text-[0.7rem] font-bold text-primary-ink">{{ $listing->platform }}</span>@endif
                        @if ($listing->isInstant())<span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-[0.7rem] font-bold text-success-ink"><flux:icon.bolt variant="mini" class="size-3" /> {{ __('Instant delivery') }}</span>@endif
                        @if ($listing->deliveryEstimate)<span class="inline-flex items-center gap-1 rounded-full bg-surface-2 px-2.5 py-1 text-[0.7rem] font-bold text-muted"><flux:icon.clock variant="mini" class="size-3" /> {{ $listing->deliveryEstimate }}</span>@endif
                        @if ($listing->badge)<span class="rounded-full bg-primary px-2.5 py-1 text-[0.7rem] font-extrabold text-primary-foreground">{{ $listing->badge }}</span>@endif
                    </div>

                    <div class="flex items-start gap-3">
                        <h1 class="min-w-0 flex-1 text-xl font-extrabold leading-snug tracking-tight sm:text-3xl">{{ $listing->title }}</h1>
                        <livewire:marketplace.favorite-toggle
                            :product-id="$listing->id"
                            :is-favorited="in_array((int) $listing->id, $favoriteProductIds, true)"
                            size="lg"
                            :wire:key="'favorite-detail-'.$listing->id"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                        @if ($listing->reviews > 0)
                            <span class="inline-flex items-center gap-1.5"><x-marketplace.stars :rating="$listing->rating" /> <b class="text-txt">{{ number_format($listing->rating, 1) }}</b> ({{ number_format($listing->reviews) }})</span>
                        @endif
                        @if (setting_bool('catalog.show_sales_count', true) && $listing->sales > 0)<span>{{ __(':n sold', ['n' => number_format($listing->sales)]) }}</span>@endif
                        @if (setting_bool('catalog.show_stock', true) && $listing->stock !== null && $listing->stock > 0)<span>{{ __(':n available', ['n' => number_format($listing->stock)]) }}</span>@endif
                    </div>

                    @if ($listing->summary)<p class="text-sm font-semibold text-muted">{{ $listing->summary }}</p>@endif
                </div>

                @if ($listing->description)
                    <div class="border-t border-line pt-5">
                        <h2 class="mb-2.5 text-[0.7rem] font-extrabold uppercase tracking-wider text-muted">{{ __('Description') }}</h2>
                        <div class="whitespace-pre-line text-sm leading-relaxed">{{ $listing->description }}</div>
                    </div>
                @endif

                <div class="flex gap-2.5 rounded-2xl bg-surface-2 p-4">
                    <flux:icon.information-circle class="mt-0.5 size-4 shrink-0 text-muted" />
                    <p class="text-xs leading-relaxed text-muted"><b class="block text-txt">{{ __('Before you buy') }}</b>
                        {{ __('Delivery details are shown only to you, after payment, and never on this page. Do not change an account password until you have confirmed it works.') }}</p>
                </div>
            </section>

            @if ($specs !== [])
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                    <h2 class="mb-4 text-base font-extrabold tracking-tight">{{ __('Specifications') }}</h2>
                    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($specs as $spec)
                            <div class="rounded-2xl border border-line bg-surface-2 p-3">
                                <dt class="mb-1 text-[0.65rem] font-extrabold uppercase tracking-wide text-muted">{{ $spec['label'] }}</dt>
                                <dd class="break-words text-sm font-bold">{{ $spec['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($listing->terms)
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                    <h2 class="mb-3 text-base font-extrabold tracking-tight">{{ __('Terms') }}</h2>
                    <div class="whitespace-pre-line text-sm leading-relaxed text-muted">{{ $listing->terms }}</div>
                </section>
            @endif

            @php
                $displaySellerName = $listing->isGreenlandOperated()
                    ? setting('site.name', config('app.name'))
                    : ($seller?->name ?? $listing->sellerName);
                $completedSales = (int) ($merchant?->completed_orders_count ?? $listing->sales);
                $sellerCompletedOrders = (int) ($merchant?->completed_orders_count ?? 0);
                $cancelledSales = (int) ($merchant?->cancelled_orders_count ?? 0);
                $sellerOrderCount = $sellerCompletedOrders + $cancelledSales;
                $sellerSuccessRate = $sellerOrderCount > 0
                    ? (int) round(($sellerCompletedOrders / $sellerOrderCount) * 100)
                    : null;
                $sellerRating = (float) ($merchant?->avg_rating ?? $listing->rating);
                $sellerReviewCount = (int) ($merchant?->reviews_count ?? $listing->reviews);
            @endphp

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <x-ui.avatar :name="$displaySellerName" :src="$seller?->avatarUrl()" size="lg" />

                    <div class="min-w-0 flex-1">
                        <p class="text-[0.7rem] font-extrabold uppercase tracking-wider text-muted">{{ __('Sold by') }}</p>
                        <div class="mt-1 flex min-w-0 items-center gap-2">
                            <h2 class="truncate text-base font-extrabold">{{ $displaySellerName }}</h2>
                            @if ($merchant?->is_verified)
                                <x-ui.badge-verified size="sm" :tooltip="__('Verified seller')" />
                            @endif
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[0.7rem] text-muted">
                            @if ($merchant?->country_code)
                                <span>{{ $merchant->country_code }}</span>
                            @endif
                            @if ($merchant?->created_at)
                                <span>{{ __('Joined :date', ['date' => $merchant->created_at->format('M Y')]) }}</span>
                            @endif
                            @if ($listing->isGreenlandOperated())
                                <span class="inline-flex items-center gap-1 text-primary-ink">
                                    <flux:icon.shield-check variant="mini" class="size-3" />
                                    {{ __('Operated by :app', ['app' => setting('site.name', config('app.name'))]) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($merchant?->status === 'active')
                        <a
                            href="{{ route('store.show', ['slug' => $merchant->slug]) }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl border border-line px-4 text-xs font-bold transition hover:border-primary hover:text-primary-ink"
                        >
                            {{ __('Visit store') }}
                        </a>
                    @endif
                </div>

                <div class="mt-5 grid grid-cols-3 gap-3 border-t border-line pt-5">
                    <div class="text-center">
                        <p class="text-base font-extrabold tabular-nums">
                            {{ $completedSales >= 1000 ? number_format($completedSales / 1000, 1).'K+' : number_format($completedSales) }}
                        </p>
                        <p class="mt-0.5 text-[0.65rem] text-muted">{{ __('Completed sales') }}</p>
                    </div>
                    <div class="border-x border-line text-center">
                        <p class="text-base font-extrabold tabular-nums">{{ $sellerSuccessRate === null ? '–' : $sellerSuccessRate.'%' }}</p>
                        <p class="mt-0.5 text-[0.65rem] text-muted">{{ __('Success rate') }}</p>
                    </div>
                    <div class="text-center">
                        <div class="flex items-center justify-center gap-1">
                            <p class="text-base font-extrabold tabular-nums">{{ $sellerReviewCount > 0 ? number_format($sellerRating, 1) : '–' }}</p>
                            @if ($sellerReviewCount > 0)
                                <flux:icon.star variant="solid" class="size-3.5 text-warning" />
                            @endif
                        </div>
                        <p class="mt-0.5 text-[0.65rem] text-muted">
                            {{ trans_choice(':count review|:count reviews', $sellerReviewCount, ['count' => number_format($sellerReviewCount)]) }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight sm:text-lg">{{ __('Buyer reviews') }}</h2>
                        <p class="mt-1 text-xs text-muted">
                            {{ trans_choice(':count review from a completed or canceled order|:count reviews from completed or canceled orders', $ratingTotal, ['count' => number_format($ratingTotal)]) }}
                        </p>
                    </div>
                    @if ($ratingTotal > 0)
                        <div class="shrink-0 text-right">
                            <div class="text-2xl font-extrabold leading-none tabular-nums">{{ number_format($ratingAverage, 1) }}</div>
                            <div class="mt-1"><x-marketplace.stars :rating="$ratingAverage" size="size-3" /></div>
                        </div>
                    @endif
                </div>

                @if ($ratingTotal > 0)
                    <div class="mb-6 grid gap-2 border-b border-line pb-5 sm:grid-cols-2 sm:gap-x-8">
                        @foreach ($ratingBreakdown as $stars => $row)
                            <div class="flex items-center gap-2.5 text-xs">
                                <span class="w-6 tabular-nums text-muted">{{ $stars }}★</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2">
                                    <div class="h-full rounded-full bg-warning" style="width: {{ $row['percent'] }}%"></div>
                                </div>
                                <span class="w-10 text-right tabular-nums text-muted">{{ $row['percent'] }}%</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-3">
                        @foreach ($reviews as $review)
                            <article wire:key="review-{{ $review->id }}" class="rounded-2xl border border-line p-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold">{{ $reviewerNames[$review->reviewer_id] ?? __('Buyer') }}</span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-1 text-[0.65rem] font-bold text-success-ink">
                                        <flux:icon.check variant="micro" class="size-3" />
                                        {{ $review->order?->status === \App\Enums\OrderStatus::Refunded ? __('Canceled order') : __('Completed order') }}
                                    </span>
                                    <time class="ml-auto text-[0.65rem] text-muted" datetime="{{ $review->created_at->toIso8601String() }}">
                                        {{ $review->created_at->diffForHumans() }}
                                    </time>
                                </div>
                                <div class="mt-2"><x-marketplace.stars :rating="$review->rating" size="size-3" /></div>
                                @if ($review->comment)
                                    <p class="mt-2 text-xs leading-relaxed text-muted">{{ $review->comment }}</p>
                                @endif
                                @if ($review->seller_reply)
                                    <div class="mt-3 rounded-xl bg-surface-2 p-3 text-[0.7rem]">
                                        <span class="font-bold">{{ __('Seller response') }}:</span>
                                        <span class="text-muted">{{ $review->seller_reply }}</span>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center">
                        <flux:icon.star class="mx-auto mb-2 size-9 text-muted opacity-40" />
                        <p class="text-sm font-bold">{{ __('No reviews yet') }}</p>
                        <p class="mt-1 text-xs text-muted">{{ __('Buyers can review after an order is completed or canceled before fulfillment.') }}</p>
                    </div>
                @endif
            </section>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <x-marketplace.purchase-panel :listing="$listing" :variants="$variants" :state="$state" :auto-open="$autoOpen" />
        </aside>
    </div>

    @foreach ([[__('More from this seller'), $moreFromSeller, 'seller'], [__('Similar listings'), $related, 'similar']] as [$heading, $items, $favoriteKeyPrefix])
        @if ($items->isNotEmpty())
            <section class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight">{{ $heading }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($items as $item)
                        <x-marketplace.listing-card :listing="$item" :favorite-product-ids="$favoriteProductIds" :favorite-key-prefix="$favoriteKeyPrefix" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    <livewire:marketplace.buy-modal />
</x-marketplace.shell>