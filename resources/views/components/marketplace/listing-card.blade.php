@props([
    'listing',
    'favoriteProductIds' => [],
    'favoriteKeyPrefix' => 'listing',
])

@php
    $showStock = setting_bool('catalog.show_stock', true);
    $showSeller = setting_bool('catalog.show_seller_names', true);
    $showSales = setting_bool('catalog.show_sales_count', true);
    $isFavorited = in_array((int) $listing->id, $favoriteProductIds, true);
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-3xl border border-line bg-surface shadow-soft hover:border-primary']) }}>
    <div class="relative aspect-[16/10] overflow-hidden bg-surface-2">
        @if ($listing->imageUrl)
            <img src="{{ $listing->imageUrl }}" alt="{{ $listing->imageAlt ?: $listing->title }}" loading="lazy" decoding="async" class="size-full object-cover">
        @else
            <div class="grid size-full place-items-center bg-brand-soft text-5xl font-extrabold text-primary-ink" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($listing->title, 0, 1)) }}
            </div>
        @endif

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($listing->badge)
                <span class="rounded-full bg-primary px-2.5 py-1 text-[0.65rem] font-extrabold text-primary-foreground">{{ $listing->badge }}</span>
            @endif
            @if ($listing->isInstant())
                <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-[0.65rem] font-extrabold text-success-ink">
                    <flux:icon.bolt variant="mini" class="size-3" /> {{ __('Instant') }}
                </span>
            @endif
        </div>

        <div class="absolute right-3 top-3">
            <livewire:marketplace.favorite-toggle
                :product-id="$listing->id"
                :is-favorited="$isFavorited"
                size="md"
                :wire:key="'favorite-'.$favoriteKeyPrefix.'-'.$listing->id"
            />
        </div>

        @if ($listing->discountPercent)
            <span class="absolute right-3 top-14 rounded-full bg-danger px-2.5 py-1 text-[0.65rem] font-extrabold text-white">−{{ $listing->discountPercent }}%</span>
        @endif

        @if ($listing->isSoldOut())
            <div class="absolute inset-0 grid place-items-center bg-background/70 backdrop-blur-sm">
                <span class="rounded-full bg-surface px-4 py-1.5 text-xs font-extrabold text-txt">{{ __('Sold out') }}</span>
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <span class="w-fit rounded-full bg-surface-2 px-2.5 py-1 text-[0.7rem] font-bold text-muted">{{ $listing->categoryName }}</span>

        <h3 class="line-clamp-2 text-sm font-extrabold leading-snug">
            <a href="{{ route('marketplace.show', ['slug' => $listing->slug]) }}" class="after:absolute after:inset-0 hover:text-primary-ink">{{ $listing->title }}</a>
        </h3>

        @if ($showSeller)
            <p class="text-xs text-muted">
                {{ $listing->isGreenlandOperated() ? __('Sold by :app', ['app' => setting('site.name', config('app.name'))]) : __('By :name', ['name' => $listing->sellerName]) }}
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.7rem] text-muted">
            @if ($listing->deliveryEstimate)
                <span class="inline-flex items-center gap-1"><flux:icon.clock variant="mini" class="size-3.5" /> {{ $listing->deliveryEstimate }}</span>
            @endif
            @if ($showStock && $listing->stock !== null && $listing->stock > 0 && $listing->stock <= 5)
                <span class="font-bold text-warning-ink">{{ __('Only :n left', ['n' => $listing->stock]) }}</span>
            @endif
            @if ($showSales && $listing->sales > 0)
                <span>{{ __(':n sold', ['n' => number_format($listing->sales)]) }}</span>
            @endif
        </div>

        <div class="mt-auto flex items-end justify-between gap-3 pt-1">
            <div>
                @if ($listing->reviews > 0)
                    <div class="mb-1 flex items-center gap-1.5 text-[0.7rem] text-muted">
                        <x-marketplace.stars :rating="$listing->rating" size="size-3" />
                        <span>{{ number_format($listing->rating, 1) }} ({{ number_format($listing->reviews) }})</span>
                    </div>
                @endif
                <p class="text-lg font-extrabold leading-none">{{ $listing->priceLabel }}</p>
                @if ($listing->compareAtLabel)
                    <p class="mt-1 text-xs text-muted line-through">{{ $listing->compareAtLabel }}</p>
                @endif
            </div>
            <a href="{{ route('marketplace.show', ['slug' => $listing->slug]) }}" aria-label="{{ __('View :title', ['title' => $listing->title]) }}" class="relative z-10 rounded-xl bg-primary-soft px-3 py-2 text-xs font-extrabold text-primary-ink">{{ __('View') }}</a>
        </div>
    </div>
</article>