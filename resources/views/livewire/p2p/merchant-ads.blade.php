@php
    use App\Enums\P2pAdStatus;
    use App\Enums\P2pMerchantStatus;
    use App\Support\P2p\P2pAmount;

    $orderStatusTones = [
        'awaiting_crypto' => 'bg-warning-soft text-warning-ink',
        'crypto_sent' => 'bg-info-soft text-info-ink',
        'completed' => 'bg-success-soft text-success-ink',
        'disputed' => 'bg-danger-soft text-danger-ink',
        'partially_settled' => 'bg-info-soft text-info-ink',
        'refunded' => 'bg-surface-2 text-muted',
        'cancelled' => 'bg-surface-2 text-muted',
        'expired' => 'bg-surface-2 text-muted',
    ];
@endphp

<div class="space-y-6">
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
        <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(17rem,.65fr)] lg:items-end">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-lucide-arrow-left-right class="size-3.5" aria-hidden="true" />
                    {{ __('Business P2P selling') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __('Sell crypto to buyers') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Post a sell offer with your asset, network, price and order limits. When a buyer places an order, manage the trade and send crypto from this workspace.') }}</p>
                <nav class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('P2P business actions') }}">
                    @if ($canPost)
                        <a href="#create-p2p-offer" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                            <x-lucide-plus class="size-4" aria-hidden="true" />
                            {{ __('Post a sell offer') }}
                        </a> 
                    @endif
                    <a href="{{ route('merchant.p2p.orders') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                        {{ __('Selling orders') }}
                        @if ($openOrderCount > 0)
                            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-extrabold text-white">{{ number_format($openOrderCount) }}</span>
                        @endif
                    </a>
                </nav>
            </div>

            <aside class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:p-5">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 text-white ring-1 ring-white/15" aria-hidden="true">
                        <x-lucide-shield class="size-5" />
                    </span>
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-[.12em] text-white/60">{{ __('How selling works') }}</p>
                        <h2 class="mt-0.5 text-sm font-extrabold text-white">{{ __('Three steps to complete a trade') }}</h2>
                    </div>
                </div>
                <ol class="mt-4 space-y-3 border-t border-white/15 pt-4 text-xs leading-relaxed text-white/80">
                    <li class="flex gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-white/15 text-[10px] font-extrabold text-white">1</span>
                        <span><strong class="text-white">{{ __('Post an offer') }}</strong> · {{ __('Set your crypto, network, price and limits.') }}</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-white/15 text-[10px] font-extrabold text-white">2</span>
                        <span><strong class="text-white">{{ __('Review the order') }}</strong> · {{ __('Buyer funds stay held in Greenland while you trade.') }}</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-white/15 text-[10px] font-extrabold text-white">3</span>
                        <span><strong class="text-white">{{ __('Send crypto') }}</strong> · {{ __('Transfer to the buyer and update the order.') }}</span>
                    </li>
                </ol>
            </aside>
        </div>
    </header>

    @error('ad')
        <x-ui.alert variant="danger" :title="__('The offer could not be published')">{{ $message }}</x-ui.alert>
    @enderror
    @error('status')
        <x-ui.alert variant="danger" :title="__('The offer status could not be updated')">{{ $message }}</x-ui.alert>
    @enderror

    @unless ($canPost)
        <div id="p2p-posting-requirements" class="scroll-mt-24">
            @if ($merchant?->status !== P2pMerchantStatus::Approved || $merchant?->terms_accepted_at === null)
                <x-ui.alert variant="warning" :title="__('Merchant approval required')">
                    <p>
                        @if ($merchant?->status === P2pMerchantStatus::Pending)
                            {{ __('Your merchant application is awaiting staff review. You can publish offers after approval and acceptance of the seller terms.') }}
                        @elseif ($merchant?->status === P2pMerchantStatus::Suspended)
                            {{ __('Your merchant account is suspended. Contact support if you believe this is an error.') }}
                        @elseif ($merchant?->status === P2pMerchantStatus::Rejected)
                            {{ __('Your merchant application was not approved. Contact support for more information.') }}
                        @else
                            {{ __('Only approved merchants who have accepted the seller terms can publish offers.') }}
                        @endif
                    </p> 
                </x-ui.alert>
            @elseif (! $hasPaidP2pListingsAccess)
                <x-ui.alert variant="brand" :title="__('A paid seller plan is required')">
                    {{ __('Choose an active paid seller plan with P2P listing access to publish sell offers. Existing orders can still be managed from your order history.') }}
                    <x-slot:actions>
                        <a href="{{ route('pricing') }}" wire:navigate>{{ __('View seller plans') }}</a>
                    </x-slot:actions>
                </x-ui.alert>
            @else
                <x-ui.alert variant="warning" :title="__('Offer publishing is temporarily unavailable')">
                    {{ __('Trading, wallet checkout, an eligible fiat currency, and an active asset/network must all be enabled before new sell offers can be published.') }}
                </x-ui.alert>
            @endif
        </div>
    @endunless

    <section class="grid gap-3 sm:grid-cols-3" aria-label="{{ __('P2P seller summary') }}">
        @foreach ([
            [__('Active sell offers'), $activeAdCount, 'tag', 'bg-primary-soft text-primary'],
            [__('All sell offers'), $totalAdCount, 'boxes', 'bg-surface-2 text-muted'],
            [__('Open orders'), $openOrderCount, 'clock-3', 'bg-warning-soft text-warning-ink'],
        ] as [$label, $count, $icon, $tone])
            <div wire:key="p2p-summary-{{ str($label)->slug() }}" class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
                </span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $label }}</span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($count) }}</span>
                </span>
            </div>
        @endforeach
    </section>

    @if ($canPost)
        <form id="create-p2p-offer" wire:submit="createAd" class="scroll-mt-24 space-y-4 rounded-2xl border border-line bg-surface p-5 shadow-soft sm:p-6">
            <h2 class="text-base font-extrabold text-txt">{{ __('Create sell offer') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Crypto asset') }}</span>
                    <select wire:model.live="assetId" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt">
                        @foreach ($assets as $assetOption)
                            <option value="{{ $assetOption->id }}">{{ $assetOption->symbol }} · {{ $assetOption->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Network') }}</span>
                    <select wire:model="assetNetworkId" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt">
                        @foreach (($selectedAsset?->assetNetworks ?? collect()) as $assetNetworkOption)
                            <option value="{{ $assetNetworkOption->id }}">{{ $assetNetworkOption->label ?: $assetNetworkOption->network->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Fiat currency') }}</span>
                    <select wire:model="fiatCurrency" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt">
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Price per coin') }}</span>
                    <input type="text" inputmode="decimal" wire:model="price" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('price')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Total crypto quantity') }}</span>
                    <input type="text" inputmode="decimal" wire:model="totalQuantity" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('totalQuantity')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Minimum order in :currency', ['currency' => $fiatCurrency ?: '']) }}</span>
                    <input type="text" inputmode="decimal" wire:model="minimumFiat" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('minimumFiat')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Maximum order in :currency', ['currency' => $fiatCurrency ?: '']) }}</span>
                    <input type="text" inputmode="decimal" wire:model="maximumFiat" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('maximumFiat')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Transfer deadline') }}</span>
                    <select wire:model="fulfilMinutes" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt">
                        @foreach ([5, 10, 15, 20, 30, 60, 120] as $minutes)
                            <option value="{{ $minutes }}">{{ trans_choice(':count minute|:count minutes', $minutes, ['count' => $minutes]) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Offer terms (optional)') }}</span>
                <textarea wire:model="terms" rows="3" maxlength="1000" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                @error('terms')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
            </label>
            <label class="flex items-start gap-2 text-xs leading-relaxed text-muted">
                <input type="checkbox" wire:model="requireVerifiedBuyer" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                <span>{{ __('Require buyers to be identity verified') }}</span>
            </label>
            <x-ui.alert variant="warning" :title="__('Transfer safety')">
                {{ __('Orders use a restricted fiat wallet hold. Crypto is transferred directly by you to the buyer; Greenland does not independently verify the blockchain transfer. Publish only offers you can fulfil.') }}
            </x-ui.alert>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center rounded-xl bg-primary px-5 text-sm font-bold text-primary-foreground disabled:opacity-50">{{ __('Publish sell offer') }}</button>
        </form>
    @endif

    <section class="space-y-3" aria-labelledby="incoming-p2p-orders-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="incoming-p2p-orders-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Incoming P2P orders') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Review buyer orders and continue the trade in the secure order chat.') }}</p>
            </div>
            <a href="{{ route('merchant.p2p.orders') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-line bg-surface px-3.5 text-xs font-extrabold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                {{ __('View all orders') }}
                <x-lucide-arrow-right class="size-3.5 text-primary" aria-hidden="true" />
            </a>
        </div>

        @forelse ($incomingOrders as $order)
            @php
                $orderStatusTone = $orderStatusTones[$order->status->value] ?? 'bg-surface-2 text-muted';
            @endphp
            <article wire:key="business-p2p-order-{{ $order->getKey() }}" class="rounded-2xl border border-line bg-surface p-4 shadow-soft sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold text-txt">{{ $order->asset_symbol }} · {{ $order->network?->name ?? $order->network_code }}</h3>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $orderStatusTone }}">{{ $order->status->label() }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ __('Order :reference · :date', ['reference' => $order->reference, 'date' => $order->created_at->format('M j, Y H:i')]) }}</p>
                        <p class="mt-1 text-xs text-muted">{{ __('Buyer') }}: <span class="font-bold text-txt">{{ $order->buyer?->name ?? __('Buyer') }}</span></p>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-right text-xs">
                        <dt class="text-muted">{{ __('Crypto') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ P2pAmount::crypto($order->quantity, (int) ($order->asset?->decimals ?? 6)) }} {{ $order->asset_symbol }}</dd>
                        <dt class="text-muted">{{ __('Fiat total') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ $order->fiat_currency }} {{ P2pAmount::fiat($order->fiat_amount, (int) ($fiatDecimals[$order->fiat_currency] ?? 2)) }}</dd>
                    </dl>
                </div>
                <div class="mt-4 flex justify-end border-t border-line pt-3">
                    <a href="{{ route('merchant.p2p.order', ['reference' => $order->reference]) }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                        {{ __('Review order') }}
                        <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-line bg-surface px-4 py-8 text-center">
                <span class="mx-auto grid size-11 place-items-center rounded-xl bg-primary-soft text-primary">
                    <x-lucide-clipboard-list class="size-5" aria-hidden="true" />
                </span>
                <p class="mt-3 text-sm font-bold text-txt">{{ __('No incoming P2P orders yet') }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('New buyer orders for your sell offers will appear here.') }}</p>
            </div>
        @endforelse
    </section>

    <div class="space-y-3">
        <div>
            <h2 class="text-lg font-extrabold text-txt">{{ __('Your offers') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Pausing or closing an offer does not cancel orders already in progress.') }}</p>
        </div>
        @forelse ($ads as $ad)
            @php
                $availableQuantity = P2pAmount::decimal($ad->total_qty)
                    ->minus(P2pAmount::decimal($ad->reserved_qty))
                    ->minus(P2pAmount::decimal($ad->sold_qty));
            @endphp
            <article wire:key="p2p-ad-{{ $ad->id }}" class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold text-txt">{{ $ad->asset?->symbol }} · {{ $ad->network?->name }}</h3>
                            <span class="rounded-full bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ str($ad->status->value)->replace('_', ' ')->title() }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ $ad->fiat_currency }} {{ P2pAmount::fiat($ad->price, (int) ($currencies->firstWhere('code', $ad->fiat_currency)?->decimal_places ?? 2)) }} / {{ $ad->asset?->symbol }} · {{ P2pAmount::crypto((string) $availableQuantity, (int) ($ad->asset?->decimals ?? 6)) }} {{ __('available') }}</p>
                        <p class="mt-1 text-xs text-muted">{{ __('Order range') }}: {{ $ad->fiat_currency }} {{ P2pAmount::fiat($ad->min_fiat_amount, (int) ($currencies->firstWhere('code', $ad->fiat_currency)?->decimal_places ?? 2)) }} – {{ $ad->fiat_currency }} {{ P2pAmount::fiat($ad->max_fiat_amount, (int) ($currencies->firstWhere('code', $ad->fiat_currency)?->decimal_places ?? 2)) }}</p>
                        @if ($ad->terms)
                            <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-muted">{{ $ad->terms }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($ad->status === P2pAdStatus::Active)
                            <button type="button" wire:click="updateStatus({{ $ad->id }}, 'paused')" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl border border-line px-4 text-xs font-bold text-txt disabled:opacity-50">{{ __('Pause') }}</button>
                            <button type="button" wire:click="updateStatus({{ $ad->id }}, 'closed')" wire:confirm="{{ __('Close this offer permanently? Open orders will continue.') }}" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl border border-red-500/40 bg-red-500/10 px-4 text-xs font-bold text-txt disabled:opacity-50">{{ __('Close offer') }}</button>
                        @elseif ($ad->status === P2pAdStatus::Paused)
                            <button type="button" wire:click="updateStatus({{ $ad->id }}, 'active')" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground disabled:opacity-50">{{ __('Resume') }}</button>
                            <button type="button" wire:click="updateStatus({{ $ad->id }}, 'closed')" wire:confirm="{{ __('Close this offer permanently? Open orders will continue.') }}" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl border border-red-500/40 bg-red-500/10 px-4 text-xs font-bold text-txt disabled:opacity-50">{{ __('Close offer') }}</button>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <x-ui.empty-state
                icon="store"
                :title="__('No sell offers yet')"
                :text="__('Your published offers will appear here. Start by creating your first offer when your account is eligible.')"
                compact
            />
        @endforelse
    </div>

    @if ($ads->hasPages())
        <nav class="flex items-center justify-between gap-3" aria-label="{{ __('Page navigation') }}">
            <button type="button" wire:click="previousPage" @disabled($ads->onFirstPage()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Previous') }}</button>
            <p class="text-sm font-semibold text-muted">{{ __('Page :current of :last', ['current' => $ads->currentPage(), 'last' => $ads->lastPage()]) }}</p>
            <button type="button" wire:click="nextPage" @disabled(! $ads->hasMorePages()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Next') }}</button>
        </nav>
    @endif
</section>
