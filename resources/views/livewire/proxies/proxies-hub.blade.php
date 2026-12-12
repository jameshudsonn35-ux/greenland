<div class="flex flex-col gap-5 text-txt" x-data>
    <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft md:flex md:items-end md:justify-between md:gap-6 md:px-8 md:py-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>
        <div class="relative min-w-0 max-w-2xl md:flex-1">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                <flux:icon.shield-check variant="outline" class="size-4" />
                {{ __($copy['page']['eyebrow']) }}
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ __($copy['page']['title']) }}</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                {{ __($copy['page']['description']) }}
            </p>
        </div>
        <div class="relative mt-5 flex w-full flex-col gap-2 md:mt-0 md:w-auto md:shrink-0 md:flex-row">
            @if ($tab === 'catalog')
                <button type="button" wire:click="setTab('orders')"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:w-auto">
                    <flux:icon.archive-box variant="outline" class="size-4" />
                    {{ __($copy['page']['my_proxies_button']) }}
                </button>
            @else
                <button type="button" wire:click="setTab('catalog')"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:w-auto">
                    <flux:icon.squares-2x2 variant="outline" class="size-4" />
                    {{ __($copy['page']['browse_offers_button']) }}
                </button>
            @endif
            <button type="button" x-on:click="$refs.howItWorks.showModal()" aria-haspopup="dialog"
                aria-controls="proxy-how-it-works"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:w-auto">
                <flux:icon.information-circle variant="outline" class="size-4" />
                {{ __($copy['page']['how_it_works_button']) }}
            </button>
        </div>
    </header>

    <dialog
        id="proxy-how-it-works"
        x-ref="howItWorks"
        wire:ignore.self
        x-on:click="if ($event.target === $refs.howItWorks) $refs.howItWorks.close()"
        aria-labelledby="proxy-how-title"
        class="m-auto max-h-[90dvh] w-[min(94vw,42rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/55 backdrop:backdrop-blur-sm"
    >
        <div class="flex max-h-[90dvh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 id="proxy-how-title" class="text-lg font-extrabold tracking-tight">{{ __($copy['how_it_works']['title']) }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __($copy['how_it_works']['intro']) }}</p>
                </div>
                <button type="button" x-on:click="$refs.howItWorks.close()" aria-label="{{ __($copy['how_it_works']['close']) }}"
                    class="grid size-10 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                    <flux:icon.x-mark variant="outline" class="size-5" />
                </button>
            </div>

            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto p-5 sm:p-6">
                <ol class="flex flex-col gap-3">
                    @foreach ($copy['how_it_works']['steps'] as $step)
                        <li wire:key="proxy-how-step-{{ $loop->index }}" class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="text-sm font-extrabold">{{ __($step['title']) }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($step['description']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <x-ui.alert variant="warning">
                    {{ __($copy['how_it_works']['note']) }}
                </x-ui.alert>
            </div>
        </div>
    </dialog>

    @if($notice)
        <x-ui.alert variant="brand" role="status" wire:key="proxy-notice">
            {{ $notice }}
        </x-ui.alert>
    @endif

    @unless($this->checkoutEnabled)
        <x-ui.alert variant="warning" :title="__('Ordering is paused')">
            {{ __('You can review existing orders, but new proxy purchases are not available right now.') }}
        </x-ui.alert>
    @endunless

    @if($tab === 'catalog')
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)] lg:items-start">
            <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="proxy-offers-title">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="proxy-offers-title" class="text-base font-extrabold tracking-tight">{{ __('Available offers') }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ __('Only provider-backed offers approved for sale are shown.') }}</p>
                    </div>
                    <label class="relative block w-full sm:max-w-xs">
                        <span class="sr-only">{{ __('Search proxy offers') }}</span>
                        <flux:icon.magnifying-glass variant="outline" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                        <input type="search" wire:model.live.debounce.300ms="search" maxlength="80"
                            class="h-11 w-full rounded-xl border border-line bg-surface-2 pl-10 pr-3 text-sm font-semibold outline-none placeholder:text-muted focus:border-primary focus:ring-4 focus:ring-primary/10"
                            placeholder="{{ __('Search type or country') }}">
                    </label>
                </div>

                @if($this->products->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-line bg-surface-2/50 px-5 py-10 text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface text-muted">
                            <flux:icon.globe-alt variant="outline" class="size-6" />
                        </span>
                        <h3 class="mt-3 text-sm font-extrabold">{{ __('No approved proxy offers available') }}</h3>
                        <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-muted">
                            {{ __('Offers will appear after a provider is configured, resale approval is recorded and a product passes review.') }}
                        </p>
                    </div>
                @else
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach($this->products as $product)
                            <article wire:key="proxy-product-{{ $product->id }}"
                                class="flex flex-col rounded-2xl border {{ $selectedProductId === $product->id ? 'border-primary/40 bg-primary-soft/40' : 'border-line bg-surface-2/40' }} p-4 transition">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                                        <flux:icon.globe-alt variant="outline" class="size-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="truncate text-sm font-extrabold">{{ $product->name }}</h3>
                                        <p class="mt-1 text-xs text-muted">
                                            {{ $product->proxy_type->label() }}
                                            <span aria-hidden="true">·</span>
                                            {{ $product->country?->name ?? __('Worldwide') }}
                                        </p>
                                    </div>
                                </div>
                                @if($product->requires_kyc)
                                    <span class="mt-3 w-fit rounded-full border border-warning/25 bg-warning/10 px-2.5 py-1 text-[10px] font-bold text-warning">
                                        {{ __('Identity verification required') }}
                                    </span>
                                @endif
                                @if($product->description)
                                    <p class="mt-3 line-clamp-3 text-xs leading-relaxed text-muted">{{ $product->description }}</p>
                                @endif
                                <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-extrabold">{{ $this->unitPriceLabel($product) }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">
                                            {{ $product->pricing_model === \App\Enums\ProxyPricingModel::PerGb ? __('per GB') : __('per IP for the term') }}
                                        </p>
                                    </div>
                                    <span class="rounded-full border border-line bg-surface px-2.5 py-1 text-[10px] font-bold text-muted">
                                        {{ implode(' · ', $product->protocols ?? []) }}
                                    </span>
                                </div>
                                <button type="button" wire:click="selectProduct({{ $product->id }})"
                                    wire:loading.attr="disabled" wire:target="selectProduct"
                                    class="mt-4 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl {{ $selectedProductId === $product->id ? 'bg-primary text-primary-foreground' : 'border border-line bg-surface text-txt hover:border-primary hover:text-primary' }} px-4 text-xs font-extrabold transition disabled:opacity-60">
                                    {{ $selectedProductId === $product->id ? __('Selected offer') : __('Choose offer') }}
                                </button>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="flex flex-col gap-4">
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="proxy-checkout-title">
                    <div>
                        <h2 id="proxy-checkout-title" class="text-base font-extrabold">{{ __($copy['checkout']['title']) }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($copy['checkout']['description']) }}</p>
                    </div>

                    @if($this->selectedProduct)
                        <form wire:submit="purchase" class="mt-5 flex flex-col gap-4">
                            <div class="rounded-2xl bg-surface-2 p-3.5">
                                <p class="text-xs font-bold">{{ $this->selectedProduct->name }}</p>
                                <p class="mt-1 text-[11px] text-muted">
                                    {{ $this->selectedProduct->proxy_type->label() }}
                                    <span aria-hidden="true">·</span>
                                    {{ $this->selectedProduct->country?->name ?? __('Worldwide') }}
                                </p>
                            </div>

                            <label class="flex flex-col gap-1.5 text-xs font-bold">
                                {{ $this->selectedProduct->pricing_model === \App\Enums\ProxyPricingModel::PerGb ? __('Traffic quantity (GB)') : __('Number of IPs') }}
                                <input type="text" inputmode="decimal" wire:model.live.debounce.300ms="quantity"
                                    class="h-11 rounded-xl border border-line bg-surface px-3 text-sm font-semibold outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                    aria-describedby="proxy-quantity-help">
                                <span id="proxy-quantity-help" class="text-[11px] font-normal text-muted">
                                    {{ __('Minimum :min', ['min' => $this->selectedProduct->min_quantity]) }}
                                    @if($this->selectedProduct->max_quantity)
                                        {{ __('· maximum :max', ['max' => $this->selectedProduct->max_quantity]) }}
                                    @endif
                                </span>
                                @error('quantity') <span class="text-danger">{{ $message }}</span> @enderror
                            </label>

                            <div class="flex items-center justify-between rounded-xl border border-line px-3.5 py-3">
                                <span class="text-xs font-semibold text-muted">{{ __('Wallet total') }}</span>
                                <span class="text-base font-extrabold tabular-nums">{{ $this->priceLabel($this->selectedProduct) }}</span>
                            </div>

                            <label class="flex items-start gap-2.5 text-xs leading-relaxed text-muted">
                                <input type="checkbox" wire:model="acceptTerms" class="mt-0.5 size-4 rounded border-line text-primary focus:ring-primary">
                                <span>{{ $this->selectedProduct->acceptable_use ?: setting_public('services.proxies.acceptable_use', __('Use proxies lawfully and only where permitted. Do not use them for fraud, harassment, unauthorized access or evading restrictions.')) }}</span>
                            </label>
                            @error('acceptTerms') <span class="text-xs text-danger">{{ $message }}</span> @enderror

                            <button type="submit" wire:loading.attr="disabled" wire:target="purchase"
                                @disabled(!$this->checkoutEnabled || $this->quotedAmount === '')
                                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50">
                                {{ __('Place order · Charge :amount', ['amount' => $this->priceLabel($this->selectedProduct)]) }}
                            </button>
                        </form>
                    @else
                        <div class="mt-5 rounded-2xl border border-dashed border-line bg-surface-2/50 px-4 py-8 text-center">
                            <p class="text-sm font-bold">{{ __('Choose an offer to continue') }}</p>
                            <p class="mt-1 text-xs text-muted">{{ __('Your total and quantity requirements will appear here.') }}</p>
                        </div>
                    @endif
                </section>

            </aside>
        </div>
    @else
        <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="my-proxies-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="my-proxies-title" class="text-base font-extrabold tracking-tight">{{ __($copy['orders']['title']) }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __($copy['orders']['description']) }}</p>
                </div>
            </div>

            @if($this->orders->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-line bg-surface-2/50 px-5 py-10 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface text-muted">
                        <flux:icon.archive-box variant="outline" class="size-6" />
                    </span>
                    <h3 class="mt-3 text-sm font-extrabold">{{ __('No proxy orders yet') }}</h3>
                    <p class="mt-1.5 text-xs text-muted">{{ __('Your orders will appear here after checkout.') }}</p>
                </div>
            @else
                <div class="mt-5 flex flex-col gap-3">
                    @foreach($this->orders as $order)
                        @php($status = $this->statusPresentation($order->status))
                        <article wire:key="proxy-order-{{ $order->id }}" class="rounded-2xl border border-line bg-surface-2/40 p-4 sm:p-5">
                            <div class="flex flex-wrap items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate text-sm font-extrabold">{{ $order->product?->name ?? __('Proxy service') }}</h3>
                                    <p class="mt-1 text-xs text-muted">
                                        {{ $order->country?->name ?? __('Worldwide') }}
                                        <span aria-hidden="true">·</span>
                                        {{ $order->reference }}
                                    </p>
                                </div>
                                <span class="rounded-full border px-2.5 py-1 text-[10px] font-extrabold {{ $status['classes'] }}">{{ $status['label'] }}</span>
                            </div>

                            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-xl bg-surface px-3 py-2.5">
                                    <dt class="text-[10px] text-muted">{{ __('Quantity') }}</dt>
                                    <dd class="mt-1 text-xs font-bold">
                                        {{ $order->pricing_model === \App\Enums\ProxyPricingModel::PerGb ? $order->quantity.' GB' : $order->quantity.' IP(s)' }}
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-surface px-3 py-2.5">
                                    <dt class="text-[10px] text-muted">{{ __('Paid') }}</dt>
                                    <dd class="mt-1 text-xs font-bold">{{ \App\Support\Marketplace\MoneyFormatter::format($order->quoted_price, $order->quote_currency) }}</dd>
                                </div>
                                <div class="rounded-xl bg-surface px-3 py-2.5">
                                    <dt class="text-[10px] text-muted">{{ __('Traffic used') }}</dt>
                                    <dd class="mt-1 text-xs font-bold">
                                        @if($order->traffic_quota_bytes)
                                            {{ number_format($order->traffic_used_bytes / 1000000000, 3) }} / {{ number_format($order->traffic_quota_bytes / 1000000000, 3) }} GB
                                        @else
                                            {{ __('Not applicable') }}
                                        @endif
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-surface px-3 py-2.5">
                                    <dt class="text-[10px] text-muted">{{ __('Ordered') }}</dt>
                                    <dd class="mt-1 text-xs font-bold">{{ $order->created_at?->diffForHumans() }}</dd>
                                </div>
                            </dl>

                            @if($order->traffic_quota_bytes)
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface" role="progressbar"
                                    aria-valuenow="{{ $order->usagePercent() ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $order->usagePercent() ?? 0 }}%"></div>
                                </div>
                            @endif

                            <div class="mt-4 flex justify-end border-t border-line pt-4">
                                <a href="{{ route('proxies.orders.show', ['reference' => $order->reference]) }}"
                                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 text-xs font-bold transition hover:border-primary hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    {{ __($copy['orders']['view_details']) }}
                                    <flux:icon.arrow-right variant="outline" class="size-4" />
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-5">{{ $this->orders->links() }}</div>
            @endif
        </section>
    @endif
</div>
