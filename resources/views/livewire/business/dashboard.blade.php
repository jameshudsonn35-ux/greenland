@php
    $businessTools = [
        ['seller.products.index', __('Products and services'), __('Create and manage your business listings.'), 'shopping-bag'],
        ['seller.orders.index', __('Customer orders'), __('Review orders and follow up on fulfillment.'), 'clipboard-document-list'],
        ['seller.conversations.index', __('Customer messages'), __('Keep customer conversations moving.'), 'chat-bubble-left-right'],
        ['seller.reviews.index', __('Customer reviews'), __('Read feedback and manage your reputation.'), 'star'],
        ['seller.analytics', __('Business analytics'), __('Track activity across your storefront.'), 'chart-bar'],
        ['seller.stories.index', __('Stories and promotions'), __('Share updates and promote your store.'), 'megaphone'],
        ['seller.wallet', __('Business wallet'), __('Review earnings, holds, and settlements.'), 'wallet'],
        ['seller.profile.edit', __('Store profile'), __('Preview your storefront and open its settings.'), 'building-storefront'],
    ];

    $otherChannels = [
        ['merchant.p2p.orders', __('P2P order desk'), __('Manage your P2P trades.'), 'arrows-right-left'],
        ['merchant.p2p.ads', __('P2P advertisements'), __('Manage your active P2P offers.'), 'tag'],
        ['giftcards.merchant-offers', __('Gift card offers'), __('Manage your gift card selling offers.'), 'gift'],
        ['seller.giftcards.orders', __('Gift-card orders'), __('Deliver gift cards and track buyer confirmations.'), 'gift'],
    ];

    $orderStatusTones = [
        'disputed' => 'bg-danger-soft text-danger-ink',
        'overdue' => 'bg-danger-soft text-danger-ink',
        'completed' => 'bg-success-soft text-success-ink',
        'delivered' => 'bg-success-soft text-success-ink',
        'refunded' => 'bg-info-soft text-info-ink',
        'canceled' => 'bg-surface-2 text-muted',
    ];

    $productStatusTones = [
        'active' => 'bg-success-soft text-success-ink',
        'pending_review' => 'bg-warning-soft text-warning-ink',
        'rejected' => 'bg-danger-soft text-danger-ink',
    ];
@endphp

<div class="space-y-7 lg:space-y-9">
    <section class="relative isolate overflow-hidden rounded-3xl border border-line bg-surface shadow-soft"
        aria-labelledby="business-welcome-title">
        <div class="pointer-events-none absolute inset-0 bg-glow" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-primary/10 blur-3xl"
            aria-hidden="true"></div>

        <div
            class="relative grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-stretch lg:gap-10 lg:p-8">
            <div class="flex min-w-0 flex-col justify-center">
                <span
                    class="inline-flex w-fit items-center gap-2 rounded-full border border-primary/20 bg-primary-soft px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-primary">
                    <flux:icon.building-storefront class="size-3.5" />
                    {{ __('Business workspace') }}
                </span>

                <h1 id="business-welcome-title"
                    class="mt-4 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">
                    {{ __('Welcome back, :name', ['name' => $firstName]) }}
                    <span aria-hidden="true">👋</span>
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                    {{ __('Manage :store, follow customer orders, and keep your business moving.', ['store' => $profile->store_name]) }}
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-surface-2 px-3 py-1.5 text-xs font-bold text-txt">
                        <flux:icon.credit-card class="size-3.5 text-primary" />
                        {{ $subscription->plan?->name ?? __('Seller plan') }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-surface-2 px-3 py-1.5 text-xs font-bold text-txt">
                        <span
                            class="size-2 rounded-full {{ $profile->status === 'active' ? 'bg-success' : 'bg-warning' }}"
                            aria-hidden="true"></span>
                        {{ __(ucfirst(str_replace('_', ' ', $profile->status))) }}
                    </span>
                </div>
            </div>

            <livewire:dashboard-wallet-summary workspace="business" />
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Business overview') }}">
        <a href="{{ route('seller.products.index') }}" wire:navigate
            class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
            <span
                class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-2.5 transition-all duration-300 group-hover:scale-110 group-hover:bg-primary/10 sm:size-14">
                <img src="{{ asset('storage/service/rocket.png') }}" alt="" loading="lazy"
                    class="size-full object-contain transition-transform duration-300 group-hover:scale-105">
            </span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Active listings') }}
            </p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($activeListingsCount) }}</p>
            <p class="mt-1 text-xs text-muted">
                {{ trans_choice(':count total listing|:count total listings', $totalListingsCount, ['count' => $totalListingsCount]) }}
            </p>
        </a>

        <a href="{{ route('seller.orders.index') }}" wire:navigate
            class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
            <span
                class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-2.5 transition-all duration-300 group-hover:scale-110 group-hover:bg-primary/10 sm:size-14">
                <img src="{{ asset('storage/service/order.png') }}" alt="" loading="lazy"
                    class="size-full object-contain transition-transform duration-300 group-hover:scale-105">
            </span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">
                {{ __('Orders needing action') }}</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($ordersNeedingActionCount) }}
            </p>
            <p class="mt-1 text-xs text-muted">{{ __('Orders to deliver or follow up') }}</p>
        </a>

        <a href="{{ route('seller.profile.edit') }}" wire:navigate
            class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
           <span
                class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-2.5 transition-all duration-300 group-hover:scale-110 group-hover:bg-primary/10 sm:size-14">
                <img src="{{ asset('storage/service/store.png') }}" alt="" loading="lazy"
                    class="size-full object-contain transition-transform duration-300 group-hover:scale-105">
            </span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Store status') }}</p>
            <p class="mt-1 truncate text-lg font-extrabold text-txt">
                {{ __(ucfirst(str_replace('_', ' ', $profile->status))) }}</p>
            <p class="mt-1 truncate text-xs text-muted">{{ $profile->store_name }}</p>
        </a>

        <a href="{{ route('seller.plan') }}" wire:navigate
            class="group rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:shadow-soft">
            <span
                class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-surface-2 p-2.5 transition-all duration-300 group-hover:scale-110 group-hover:bg-primary/10 sm:size-14">
                <img src="{{ asset('storage/service/bank-card.png') }}" alt="" loading="lazy"
                    class="size-full object-contain transition-transform duration-300 group-hover:scale-105">
            </span>
            <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Seller plan') }}</p>
            <p class="mt-1 truncate text-lg font-extrabold text-txt">
                {{ $subscription->plan?->name ?? __('Seller plan') }}</p>
            <p class="mt-1 text-xs text-muted">
                {{ \App\Support\Marketplace\MoneyFormatter::format($subscription->amount, $subscription->currency_code) }}
                / {{ $subscription->billing_cycle === 'yearly' ? __('year') : __('month') }}</p>
        </a>
    </section>

    <section aria-labelledby="business-tools-title">
        <div class="mb-3">
            <h2 id="business-tools-title" class="text-base font-extrabold tracking-tight text-txt">
                {{ __('Business tools') }}</h2>
            <p class="mt-1 text-xs text-muted">
                {{ __('Everything you need to run your storefront and serve your customers.') }}</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($businessTools as [$routeName, $label, $description, $icon])
                <a wire:key="business-tool-{{ $routeName }}" href="{{ route($routeName) }}" wire:navigate
                    class="group flex min-h-24 items-start gap-3 rounded-2xl border border-line bg-surface p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:bg-primary/5 hover:shadow-soft">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-primary transition group-hover:bg-primary/10">
                        <flux:icon :name="$icon" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold text-txt group-hover:text-primary">{{ $label }}</span>
                        <span class="mt-1 block text-xs leading-relaxed text-muted">{{ $description }}</span>
                    </span>
                    <flux:icon.arrow-right
                        class="mt-1 size-4 shrink-0 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
                </a>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="other-channels-title">
        <div class="mb-3">
            <h2 id="other-channels-title" class="text-base font-extrabold tracking-tight text-txt">
                {{ __('More selling channels') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Manage additional ways to reach customers.') }}</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($otherChannels as [$routeName, $label, $description, $icon])
                <a wire:key="business-channel-{{ $routeName }}" href="{{ route($routeName) }}" wire:navigate
                    class="group flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 transition hover:border-primary/40 hover:bg-primary/5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-primary">
                        <flux:icon :name="$icon" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold text-txt">{{ $label }}</span>
                        <span class="mt-1 block text-xs text-muted">{{ $description }}</span>
                    </span>
                    <flux:icon.arrow-right
                        class="size-4 shrink-0 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="min-w-0" aria-labelledby="business-recent-orders-title">
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <h2 id="business-recent-orders-title" class="text-base font-extrabold tracking-tight text-txt">
                        {{ __('Recent customer orders') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('A quick look at your latest business activity.') }}</p>
                </div>
                <a href="{{ route('seller.orders.index') }}" wire:navigate
                    class="shrink-0 text-xs font-bold text-primary hover:underline">{{ __('View all') }}</a>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="rounded-2xl border border-dashed border-line bg-surface px-4 py-10 text-center">
                    <span
                        class="mx-auto grid size-11 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.clipboard-document-list
                            class="size-5" /></span>
                    <p class="mt-3 text-sm font-bold text-txt">{{ __('No customer orders yet') }}</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Orders for your store will appear here.') }}</p>
                </div>
            @else
                <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-soft">
                    @foreach ($recentOrders as $order)
                        @php
                            $orderStatus = $order->status->value;
                            $statusTone = $orderStatusTones[$orderStatus] ?? 'bg-primary-soft text-primary';
                        @endphp
                        <li wire:key="business-order-{{ $order->getKey() }}">
                            <a href="{{ route('seller.orders.show', ['uuid' => $order->uuid]) }}" wire:navigate
                                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition hover:bg-surface-2/60 sm:px-5">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                                    <flux:icon.cube class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate text-sm font-bold text-txt group-hover:text-primary">{{ __('Order #:number', ['number' => $order->order_number]) }}</span>
                                    <span
                                        class="mt-0.5 block truncate text-xs text-muted">{{ $order->buyer?->name ?? __('Customer') }}
                                        · {{ $order->created_at?->diffForHumans() }}</span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span
                                        class="block text-sm font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $order->currency_code) }}</span>
                                    <span
                                        class="mt-1 inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusTone }}">{{ __(ucfirst(str_replace('_', ' ', $orderStatus))) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0" aria-labelledby="business-top-products-title">
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <h2 id="business-top-products-title" class="text-base font-extrabold tracking-tight text-txt">
                        {{ __('Top products and services') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Your listings with the most sales and views.') }}</p>
                </div>
                <a href="{{ route('seller.products.index') }}" wire:navigate
                    class="shrink-0 text-xs font-bold text-primary hover:underline">{{ __('View all') }}</a>
            </div>

            @if ($topProducts->isEmpty())
                <div class="rounded-2xl border border-dashed border-line bg-surface px-4 py-10 text-center">
                    <span
                        class="mx-auto grid size-11 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.shopping-bag
                            class="size-5" /></span>
                    <p class="mt-3 text-sm font-bold text-txt">{{ __('Your listings will appear here') }}</p>
                    <p class="mt-1 text-xs text-muted">
                        {{ __('Add products or services to start building your storefront.') }}</p>
                    <a href="{{ route('seller.products.index') }}" wire:navigate
                        class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Manage products') }}</a>
                </div>
            @else
                <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface shadow-soft">
                    @foreach ($topProducts as $product)
                        @php
                            $productStatusTone = $productStatusTones[$product->status] ?? 'bg-surface-2 text-muted';
                        @endphp
                        <li wire:key="business-product-{{ $product->getKey() }}">
                            <a href="{{ route('seller.products.index') }}" wire:navigate
                                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition hover:bg-surface-2/60 sm:px-5">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                                    <flux:icon.cube class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate text-sm font-bold text-txt group-hover:text-primary">{{ $product->title }}</span>
                                    <span
                                        class="mt-0.5 block truncate text-xs text-muted">{{ trans_choice(':count sale|:count sales', $product->sales_count, ['count' => $product->sales_count]) }}
                                        ·
                                        {{ trans_choice(':count view|:count views', $product->views_count, ['count' => $product->views_count]) }}</span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span
                                        class="block text-sm font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($product->price, $product->currency_code) }}</span>
                                    <span
                                        class="mt-1 inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold {{ $productStatusTone }}">{{ __(ucfirst(str_replace('_', ' ', $product->status))) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>