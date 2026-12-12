<x-layouts::app :title="__('Dashboard')">
    @php
        $statusTones = [
            'success' => 'bg-success-soft text-success-ink',
            'warning' => 'bg-warning-soft text-warning-ink',
            'info' => 'bg-info-soft text-info-ink',
            'danger' => 'bg-danger-soft text-danger-ink',
            'muted' => 'bg-surface-2 text-muted',
        ];
    @endphp

    <div class="space-y-7 lg:space-y-9">

        {{-- ───────── Welcome ───────── --}}
        <section class="relative isolate overflow-hidden rounded-3xl border border-line bg-surface shadow-soft"
                 aria-labelledby="dashboard-welcome-title">
            <div class="pointer-events-none absolute inset-0 bg-glow" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 -top-28 size-72 rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>

            <div class="relative grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-stretch lg:gap-10 lg:p-8">
                <div class="flex min-w-0 flex-col justify-center">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-primary/20 bg-primary-soft px-3 py-1 text-[11px] font-extrabold uppercase tracking-[0.12em] text-primary-ink">
                        <x-lucide-sparkles class="size-3.5" aria-hidden="true" />
                        {{ __('Your :app dashboard', ['app' => setting('site.name', config('app.name'))]) }}
                    </span>

                    <h1 id="dashboard-welcome-title" class="mt-4 text-balance text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl lg:text-[2rem]">
                        {{ __('Welcome back, :name', ['name' => $firstName]) }}
                        <span aria-hidden="true">👋</span>
                    </h1>

                    <p class="mt-2.5 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                        {{ __('Pick up where you left off, follow your orders and discover services from sellers on :app.', ['app' => setting('site.name', config('app.name'))]) }}
                    </p>

                </div>

                <livewire:dashboard-wallet-summary />
            </div>
        </section>

        {{-- ───────── Announcement ───────── --}}
        @if ($announcement)
            @php
                $tone = match ($announcement->type->value) {
                    'warning', 'maintenance' => ['box' => 'border-warning/30 bg-warning-soft', 'icon' => 'bg-warning/15 text-warning-ink', 'label' => __('Important update')],
                    'success' => ['box' => 'border-success/30 bg-success-soft', 'icon' => 'bg-success/15 text-success-ink', 'label' => __('Good news')],
                    'promo' => ['box' => 'border-primary/25 bg-primary-soft', 'icon' => 'bg-primary/15 text-primary-ink', 'label' => __('For you')],
                    default => ['box' => 'border-info/30 bg-info-soft', 'icon' => 'bg-info/15 text-info-ink', 'label' => __('Platform update')],
                };
                // A dismissed announcement stays dismissed until it is edited (the key includes updated_at).
                $dismissKey = 'gl.announcement.'.$announcement->getKey().'.'.($announcement->updated_at?->timestamp ?? 0);
            @endphp

            <section
                x-data="{
                    key: @js($dismissKey),
                    dismissible: @js((bool) $announcement->is_dismissible),
                    dismissed: false,
                    init() {
                        if (! this.dismissible) return;
                        try { this.dismissed = localStorage.getItem(this.key) === '1'; } catch (e) {}
                    },
                    dismiss() {
                        this.dismissed = true;
                        try { localStorage.setItem(this.key, '1'); } catch (e) {}
                    },
                }"
                x-show="! dismissed"
                x-cloak
                class="relative flex items-start gap-3.5 overflow-hidden rounded-2xl border p-4 sm:gap-4 sm:p-5 {{ $tone['box'] }}"
                aria-label="{{ __('Platform announcement') }}"
            >
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone['icon'] }}">
                    <x-lucide-megaphone class="size-5" aria-hidden="true" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-muted">{{ $tone['label'] }}</p>
                    <h2 class="mt-1 text-sm font-extrabold leading-snug text-txt sm:text-base">{{ __($announcement->title) }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted sm:text-sm">{{ __($announcement->body) }}</p>

                    @if ($announcementUrl && filled($announcement->cta_label))
                        <a href="{{ $announcementUrl }}"
                           @if ($announcementLinkIsInternal) wire:navigate @else rel="noopener noreferrer" @endif
                           class="mt-3 inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-extrabold text-txt underline-offset-2 transition hover:bg-surface/70 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            {{ __($announcement->cta_label) }}
                            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                    @endif
                </div>

                @if ($announcement->is_dismissible)
                    <button type="button" x-on:click="dismiss()" aria-label="{{ __('Dismiss announcement') }}"
                            class="grid size-8 shrink-0 place-items-center rounded-lg text-muted transition hover:bg-surface/70 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        <x-lucide-x class="size-4" aria-hidden="true" />
                    </button>
                @endif
            </section>
        @endif

        {{-- ───────── Quick actions ───────── --}}
        <section aria-labelledby="dashboard-actions-title">
            <x-dashboard.section-head
                id="dashboard-actions-title"
                :title="__('Quick actions')"
                :subtitle="__('The services and account tools you may need first.')"
            />  
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 sm:gap-4 xl:grid-cols-6">
                @foreach ($quickActions as $action)
                    <a href="{{ $action['url'] }}"
                        wire:navigate
                        aria-label="{{ $action['label'] }}"
                        class="group flex min-w-0 flex-col items-center justify-center gap-3 rounded-2xl border border-line/70 bg-surface px-2 py-4 text-center transition-all duration-300 hover:-translate-y-1 hover:border-primary/40 hover:bg-primary/5 hover:shadow-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:min-h-28 sm:px-3 sm:py-5">

                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-2.5 transition-all duration-300 group-hover:scale-110 group-hover:bg-primary/10 sm:size-14">
                            <img
                                src="{{ asset('storage/'.$action['icon']) }}"
                                alt=""
                                loading="lazy"
                                class="size-full object-contain transition-transform duration-300 group-hover:scale-105">
                        </span>

                        <span class="w-full truncate text-[10px] font-bold leading-tight text-txt transition-colors group-hover:text-primary sm:text-xs">
                            {{ $action['label'] }}
                        </span>
                    </a>
                @endforeach  
            </div>
        </section>

        {{-- ───────── Seller stories ───────── --}}
        <livewire:social.story-viewer />

        {{-- ───────── Recent orders + top merchants ───────── --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3 xl:gap-8">

            <section class="min-w-0 xl:col-span-2" aria-labelledby="recent-orders-title">
                <x-dashboard.section-head
                    id="recent-orders-title"
                    :title="__('Recent orders')"
                    :subtitle="__('A quick look at your latest purchases.')"
                    :href="saferoute('orders')"
                    :link="__('View all')"
                />

                @if ($recentOrders->isEmpty())
                    <div class="rounded-2xl border border-dashed border-line bg-surface px-4 py-10 text-center sm:px-6 sm:py-12">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary-ink">
                            <x-lucide-shopping-bag class="size-6" aria-hidden="true" />
                        </span>
                        <p class="mt-3 text-sm font-bold text-txt">{{ __('No orders yet') }}</p>
                        <p class="mb-4 mt-1 text-xs text-muted">{{ __('Your first purchase will appear here.') }}</p>
                        <a href="{{ saferoute('marketplace.index') }}" wire:navigate
                           class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            {{ __('Start shopping') }}
                        </a>
                    </div>
                @else
                    <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-soft">
                        @foreach ($recentOrders as $order)
                            @php
                                $orderUrl = saferoute('marketplace.order.show', ['uuid' => $order['uuid']]);
                                $pill = $statusTones[$order['status_tone'] ?? 'muted'] ?? $statusTones['muted'];
                            @endphp

                            <li>
                                <a href="{{ $orderUrl }}" @if ($orderUrl !== '#') wire:navigate @endif
                                   class="group flex min-w-0 items-center gap-3.5 px-4 py-3.5 transition hover:bg-surface-2/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40 sm:px-5">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary-ink">
                                        <x-lucide-package-check class="size-5" aria-hidden="true" />
                                    </span>

                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-extrabold text-txt group-hover:text-primary-ink">{{ $order['title'] }}</span>
                                        <span class="mt-0.5 block truncate text-xs text-muted">
                                            {{ __('Order #:number', ['number' => $order['number']]) }}
                                            · {{ trans_choice(':count item|:count items', $order['items_count'], ['count' => $order['items_count']]) }}
                                        </span>
                                        <span class="mt-0.5 block text-[11px] text-muted">{{ $order['created_at']?->diffForHumans() }}</span>
                                    </span>

                                    <span class="shrink-0 text-right">
                                        <span class="block text-sm font-extrabold tabular-nums text-txt">{{ $order['total'] }}</span>
                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $pill }}">{{ $order['status'] }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="min-w-0" aria-labelledby="top-merchants-title">
                <x-dashboard.section-head
                    id="top-merchants-title"
                    :title="__('Top merchants')"
                    :subtitle="__('Highest rated sellers')"
                    :href="saferoute('marketplace.index')"
                    :link="__('Explore')"
                />

                @if ($topMerchants->isEmpty())
                    <div class="rounded-2xl border border-dashed border-line bg-surface px-4 py-10 text-center">
                        <p class="text-xs leading-relaxed text-muted">{{ __('The merchant leaderboard appears once stores are live.') }}</p>
                    </div>
                @else
                    <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-soft">
                        @foreach ($topMerchants as $merchant)
                            <li wire:key="dashboard-merchant-{{ $merchant->id }}">
                                <a href="{{ route('store.show', ['slug' => $merchant->slug]) }}" wire:navigate
                                   class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition hover:bg-surface-2/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40">
                                    <x-ui.avatar :name="$merchant->user->name" :src="$merchant->user->avatarUrl()" size="md" />

                                    <span class="min-w-0 flex-1">
                                        <span class="flex min-w-0 items-center gap-1.5">
                                            <span class="truncate text-sm font-bold text-txt group-hover:text-primary-ink">{{ $merchant->user->name }}</span>
                                            @if ($merchant->is_verified)
                                                <x-ui.badge-verified size="xs" />
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block truncate text-xs text-muted">{{ $merchant->store_name }}</span>
                                        <span class="mt-0.5 block truncate text-[11px] text-muted">
                                            {{ $merchant->country_code ?: __('Greenland') }} ·
                                            {{ trans_choice(':count sale|:count sales', (int) $merchant->completed_orders_count, ['count' => number_format((int) $merchant->completed_orders_count)]) }}
                                        </span>
                                    </span>

                                    <span class="shrink-0 text-right">
                                        @if ((int) $merchant->reviews_count > 0)
                                            <span class="inline-flex items-center gap-1 text-sm font-bold text-txt">
                                                <x-lucide-star class="size-4 fill-amber-400 text-amber-400" aria-hidden="true" />
                                                {{ number_format((float) $merchant->avg_rating, 1) }}
                                            </span>
                                            <span class="mt-0.5 block text-[11px] text-muted">
                                                {{ trans_choice(':count review|:count reviews', (int) $merchant->reviews_count, ['count' => number_format((int) $merchant->reviews_count)]) }}
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold text-muted">{{ __('New store') }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- ───────── Categories ───────── --}}
        @if ($categories->isNotEmpty())
            <section aria-labelledby="categories-title">
                <x-dashboard.section-head
                    id="categories-title"
                    :title="__('Browse categories')"
                    :subtitle="__('Explore marketplace categories and find the right fit.')"
                    :href="saferoute('marketplace.index')"
                    :link="__('See all')"
                />

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                    @foreach ($categories as $category)
                        <a href="{{ saferoute('marketplace.index', ['category' => $category->slug]) }}" wire:navigate
                           wire:key="dashboard-category-{{ $category->id }}"
                           class="group flex min-h-24 min-w-0 items-center gap-3 rounded-2xl border border-line bg-surface p-3.5 shadow-soft transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            @if ($category->imageUrl)
                                <img src="{{ $category->imageUrl }}" alt="" loading="lazy" decoding="async" class="size-11 shrink-0 rounded-xl object-cover">
                            @else
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary-ink">{{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}</span>
                            @endif

                            <span class="min-w-0">
                                <span class="line-clamp-2 block text-xs font-extrabold leading-snug text-txt group-hover:text-primary-ink">{{ $category->name }}</span>
                                <span class="mt-1 block text-[11px] text-muted">{{ trans_choice(':count listing|:count listings', $category->count, ['count' => $category->count]) }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ───────── Recommendations ───────── --}}
        @if ($recommendations->isNotEmpty())
            <section aria-labelledby="recommendations-title">
                <x-dashboard.section-head
                    id="recommendations-title"
                    :title="__('Popular marketplace picks')"
                    :subtitle="__('A few products buyers are choosing right now.')"
                    :href="saferoute('marketplace.index')"
                    :link="__('Visit marketplace')"
                />

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($recommendations as $listing)
                        <x-marketplace.listing-card :listing="$listing" :favorite-product-ids="$favoriteProductIds"
                            favorite-key-prefix="dashboard" wire:key="dashboard-listing-{{ $listing->id }}" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ───────── Merchant CTA ───────── --}}
        @if ($showMerchantCta)
            <section class="relative isolate overflow-hidden rounded-3xl bg-primary-deep bg-brand-dark p-5 text-white shadow-lift sm:p-8"
                     aria-labelledby="merchant-cta-title">
                <div class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full border border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-6 -top-10 size-44 rounded-full border border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-24 left-1/3 size-56 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>

                <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-extrabold uppercase tracking-[0.12em] text-white/90">
                            <x-lucide-store class="size-3.5" aria-hidden="true" />
                            {{ __('Merchant program') }}
                        </span>

                        <h2 id="merchant-cta-title" class="mt-3 text-balance text-xl font-extrabold leading-tight tracking-tight sm:text-2xl">
                            {{ __('Turn your digital skills into a Greenland store') }}
                        </h2>
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-white/80">
                            {{ __('Reach buyers, manage orders and grow your business with a dedicated merchant workspace.') }}
                        </p>

                        <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs font-semibold text-white/85">
                            @foreach ([__('Public storefront'), __('Order management'), __('Seller tools')] as $benefit)
                                <li class="inline-flex items-center gap-1.5">
                                    <x-lucide-circle-check class="size-4 text-white" aria-hidden="true" />
                                    {{ $benefit }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <a href="{{ $onboardingUrl }}" wire:navigate
                       class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        {{ __('Become a merchant') }}
                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>
            </section>
        @endif
    </div>
</x-layouts::app>