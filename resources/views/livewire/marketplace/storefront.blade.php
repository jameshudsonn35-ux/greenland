@php
    $sellerName = trim((string) $merchant->user?->name) ?: __('Seller');
    $storeName = trim((string) $merchant->store_name) ?: $sellerName;
    $initials = \Illuminate\Support\Str::of($storeName ?: '?')
        ->explode(' ')
        ->take(2)
        ->map(fn ($word) => mb_substr($word, 0, 1))
        ->implode('');
@endphp

<div class="space-y-5">
    <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
        <a href="{{ route('marketplace.index') }}" wire:navigate class="transition hover:text-primary-ink">{{ __('Marketplace') }}</a>
        <flux:icon.chevron-right variant="micro" class="size-3 opacity-60" />
        <span class="font-bold text-txt" aria-current="page">{{ $storeName }}</span>
    </nav>

    @if ($isOwner)
        <section class="flex flex-col gap-3 rounded-2xl border border-primary/20 bg-primary-soft/40 p-4 sm:flex-row sm:items-center sm:justify-between" aria-label="{{ __('Storefront preview') }}">
            <div class="flex min-w-0 items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                    <flux:icon.building-storefront class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-txt">{{ __('Your storefront') }}</h2>
                    <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ __('You are viewing your store as customers see it. Update your details whenever you need to.') }}</p>
                </div>
            </div>
            <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-surface px-3 py-1.5 text-[10px] font-extrabold text-muted">
                <span class="size-1.5 rounded-full {{ $isLive ? 'bg-success' : 'bg-warning' }}" aria-hidden="true"></span>
                {{ $isLive ? __('Published') : __('Private preview') }}
            </span>
        </section>
    @endif

    <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
        <div
            class="relative isolate h-32 sm:h-48"
            style="background: linear-gradient(135deg, {{ $accent }}, color-mix(in srgb, {{ $accent }} 35%, #0f172a))"
        >
            @if ($cover)
                <img src="{{ $cover }}" alt="" class="absolute inset-0 size-full object-cover">
            @endif
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/35 to-transparent"></div>
        </div>

        <div class="px-4 pb-5 sm:px-6">
            <div class="flex flex-wrap items-end gap-3 sm:gap-4">
                <span class="relative z-10 -mt-9 rounded-2xl bg-surface p-1 shadow-soft sm:-mt-11">
                    @if ($display['url'])
                        <img src="{{ $display['url'] }}" alt="{{ $storeName }}" class="size-18 rounded-xl object-cover sm:size-22">
                    @else
                        <span class="grid size-18 place-items-center rounded-xl text-xl font-extrabold text-white sm:size-22 sm:text-2xl" style="background: {{ $accent }}">
                            {{ $initials }}
                        </span>
                    @endif
                </span>

                <div class="relative z-10 min-w-0 flex-1 pb-1 pt-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-extrabold tracking-tight text-txt sm:text-2xl">{{ $storeName }}</h1>
                        @if ($merchant->is_verified)
                            <x-ui.badge-verified size="sm" :tooltip="__('Verified seller')" />
                        @endif
                    </div>
                    @if ($merchant->tagline)
                        <p class="mt-1 text-sm font-semibold text-muted">{{ $merchant->tagline }}</p>
                    @endif
                    @if ($sellerName !== $storeName)
                        <p class="mt-1 text-xs font-medium text-muted">{{ __('Sold by :name', ['name' => $sellerName]) }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-muted">
                        @if ($merchant->country_code)
                            <span class="inline-flex items-center gap-1"><flux:icon.map-pin variant="micro" class="size-3.5" /> {{ $merchant->country_code }}</span>
                        @endif
                        <span>{{ __('Member since :date', ['date' => $merchant->created_at->format('M Y')]) }}</span>
                    </div>
                </div>

                <div class="relative z-10 flex w-full flex-wrap gap-2 pb-1 sm:w-auto sm:justify-end">
                    @if ($isOwner)
                        <a href="{{ route('seller.settings') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            <flux:icon.pencil-square class="size-4" />
                            {{ __('Edit store') }}
                        </a>
                    @else
                        @if ($viewer instanceof \App\Models\User)
                            <button
                                type="button"
                                wire:click="toggleFollow"
                                wire:loading.attr="disabled"
                                wire:target="toggleFollow"
                                aria-pressed="{{ $following ? 'true' : 'false' }}"
                                class="{{ $following ? 'border border-primary/20 bg-primary-soft text-primary-ink hover:bg-primary-soft/70' : 'bg-primary text-primary-foreground hover:bg-primary-hover' }} inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                            >
                                <flux:icon.heart :variant="$following ? 'solid' : 'outline'" class="size-4" />
                                {{ $following ? __('Following') : __('Follow') }}
                            </button>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                <flux:icon.heart class="size-4" />
                                {{ __('Sign in to follow') }}
                            </a>
                        @endif

                        @if ($viewer instanceof \App\Models\User && $viewer->hasVerifiedEmail())
                            <button
                                type="button"
                                wire:click="messageSeller"
                                wire:loading.attr="disabled"
                                wire:target="messageSeller"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                            >
                                <flux:icon.chat-bubble-left-right class="size-4" />
                                {{ __('Message') }}
                            </button>
                        @elseif ($viewer instanceof \App\Models\User && Route::has('verification.notice'))
                            <a href="{{ route('verification.notice') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface">
                                <flux:icon.chat-bubble-left-right class="size-4" />
                                {{ __('Verify to message') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface">
                                <flux:icon.chat-bubble-left-right class="size-4" />
                                {{ __('Sign in to message') }}
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-2 border-t border-line pt-4 sm:grid-cols-4 sm:gap-3 sm:pt-5">
                @foreach ($headerStats as [$label, $value])
                    <div class="rounded-xl bg-surface-2 px-3 py-2.5 text-center">
                        <dd class="text-sm font-extrabold tabular-nums text-txt">{{ $value }}</dd>
                        <dt class="mt-0.5 text-[10px] text-muted">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    @error('message')
        <p role="alert" class="rounded-xl border border-danger/25 bg-danger-soft p-3 text-xs font-semibold text-danger-ink">{{ $message }}</p>
    @enderror

    @if (! $isLive)
        <div class="rounded-2xl border border-border bg-surface-2 p-4 text-xs leading-relaxed text-muted" role="status">
            <span class="font-bold text-txt">{{ __('This store is temporarily unavailable.') }}</span>
            {{ $isOwner ? __('Your store is not active yet. Visitors cannot see it until it is activated.') : __('Check back soon.') }}
        </div>
    @endif

    <div class="no-scrollbar -mx-1 overflow-x-auto px-1">
        <div class="inline-flex gap-1 rounded-xl border border-line bg-surface-2 p-1" role="tablist" aria-label="{{ __('Store sections') }}">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $key }}')"
                    class="whitespace-nowrap rounded-lg px-4 py-2 text-xs font-bold transition {{ $tab === $key ? 'bg-surface text-txt shadow-sm' : 'text-muted hover:text-txt' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($tab === 'listings')
        <section class="space-y-4" aria-label="{{ __('Store listings') }}">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">{{ __('Search this store') }}</span>
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        maxlength="{{ config('marketplace.search.max_length', 60) }}"
                        class="h-11 w-full rounded-xl border border-line bg-surface pl-10 pr-3 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20"
                        placeholder="{{ __('Search this store...') }}"
                        aria-label="{{ __('Search this store') }}"
                    >
                </label>

                <label class="sm:w-56">
                    <span class="sr-only">{{ __('Sort listings') }}</span>
                    <select wire:model.live="sort" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-semibold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" aria-label="{{ __('Sort listings') }}">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @if (count($categories) > 1)
                <div class="no-scrollbar flex gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('Filter by category') }}">
                    <button
                        type="button"
                        wire:click="setCategory('')"
                        aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $category === '' ? 'border-primary bg-primary text-primary-foreground' : 'border-line bg-surface text-muted hover:border-primary/40 hover:text-txt' }}"
                    >{{ __('All') }}</button>
                    @foreach ($categories as $categoryOption)
                        <button
                            type="button"
                            wire:key="store-category-{{ $categoryOption['slug'] }}"
                            wire:click="setCategory('{{ $categoryOption['slug'] }}')"
                            aria-pressed="{{ $category === $categoryOption['slug'] ? 'true' : 'false' }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $category === $categoryOption['slug'] ? 'border-primary bg-primary text-primary-foreground' : 'border-line bg-surface text-muted hover:border-primary/40 hover:text-txt' }}"
                        >
                            {{ $categoryOption['name'] }}
                            <span class="{{ $category === $categoryOption['slug'] ? 'text-primary-foreground/75' : 'text-muted' }}">{{ $categoryOption['count'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div wire:loading.class="opacity-60" wire:target="search,sort,category,setCategory,gotoPage,nextPage,previousPage">
                @if ($listings->isEmpty())
                    <div class="rounded-3xl border border-dashed border-line bg-surface px-5 py-12 text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface-2 text-muted">
                            <flux:icon.shopping-bag class="size-6" />
                        </span>
                        <h2 class="mt-4 text-sm font-extrabold text-txt">
                            {{ $searchActive ? __('No listings match') : __('No listings yet') }}
                        </h2>
                        <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted">
                            {{ $searchActive ? __('Try a different search or category.') : __('New listings from this seller will appear here.') }}
                        </p>
                        @if ($searchActive)
                            <button type="button" wire:click="clearFilters" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:bg-surface">
                                {{ __('Clear filters') }}
                            </button>
                        @endif
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($listings as $listing)
                            <x-marketplace.listing-card
                                :listing="$listing"
                                :favorite-product-ids="$favoriteProductIds"
                                :favorite-key-prefix="'store-'.$merchant->getKey()"
                                wire:key="store-listing-{{ $listing->id }}"
                            />
                        @endforeach
                    </div>
                    <x-marketplace.pagination :paginator="$listings" />
                @endif
            </div>
        </section>
    @elseif ($tab === 'reviews')
        <section class="space-y-3" aria-label="{{ __('Seller reviews') }}">
            @forelse ($reviews as $review)
                <article wire:key="store-review-{{ $review['id'] }}" class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-bold text-txt">{{ $review['reviewer'] }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-[10px] font-bold text-success-ink">
                            <flux:icon.check class="size-3" />
                            {{ $review['canceled_order'] ? __('Canceled order') : __('Completed order') }}
                        </span>
                        <time class="ml-auto text-[11px] text-muted" datetime="{{ $review['created_at']?->toIso8601String() }}">
                            {{ $review['created_at']?->format('M j, Y') }}
                        </time>
                    </div>
                    <div class="mt-2">
                        <x-marketplace.stars :rating="$review['rating']" size="size-3.5" />
                    </div>
                    @if ($review['comment'])
                        <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-txt">{{ $review['comment'] }}</p>
                    @endif
                    @if ($review['reply'])
                        <div class="mt-3 rounded-xl bg-surface-2 p-3.5 text-xs leading-relaxed">
                            <span class="font-bold text-txt">{{ __('Seller reply') }}:</span>
                            <span class="text-muted">{{ $review['reply'] }}</span>
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-line bg-surface px-5 py-12 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-warning-soft text-warning-ink">
                        <flux:icon.star class="size-6" />
                    </span>
                    <h2 class="mt-4 text-sm font-extrabold text-txt">{{ __('No reviews yet') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Verified buyer reviews will appear here.') }}</p>
                </div>
            @endforelse
            @if ($reviews?->hasPages())
                <x-marketplace.pagination :paginator="$reviews" />
            @endif
        </section>
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
            <div class="space-y-5">
                <section class="rounded-2xl border border-line bg-surface p-5 sm:p-6">
                    <h2 class="text-base font-extrabold tracking-tight text-txt sm:text-lg">{{ __('About :name', ['name' => $storeName]) }}</h2>
                    @if ($merchant->bio)
                        <p class="mt-3 max-w-3xl whitespace-pre-line text-base leading-7 text-txt">{{ $merchant->bio }}</p>
                    @else
                        <p class="mt-3 text-sm leading-6 text-muted">{{ __('This seller has not added a store description yet.') }}</p>
                    @endif
                </section>

                <section class="rounded-2xl bg-primary-soft p-4">
                    <div class="flex items-start gap-2.5">
                        <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-primary" />
                        <p class="text-[11px] leading-relaxed text-muted">
                            <span class="mb-0.5 block font-bold text-primary">{{ __('Buyer protection') }}</span>
                            {{ __('Your payment is held securely until your order is completed. Keep payments and conversations on Greenland.') }}
                        </p>
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-line bg-surface p-5">
                    <h2 class="mb-4 text-sm font-extrabold tracking-tight text-txt">{{ __('Store details') }}</h2>
                    <dl class="space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">{{ __('Member since') }}</dt>
                            <dd class="text-right font-semibold text-txt">{{ $merchant->created_at->format('M Y') }}</dd>
                        </div>
                        @if ($merchant->country_code)
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">{{ __('Location') }}</dt>
                                <dd class="text-right font-semibold text-txt">{{ $merchant->country_code }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">{{ __('Identity') }}</dt>
                            <dd class="text-right font-semibold text-txt">{{ $merchant->is_verified ? __('Verified') : __('Not verified yet') }}</dd>
                        </div>
                        @if ($merchant->response_rate > 0)
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">{{ __('Response rate') }}</dt>
                                <dd class="text-right font-semibold text-txt">{{ $merchant->response_rate }}%</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </aside>
        </div>
    @endif
</div>
