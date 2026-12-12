@php
    use App\Enums\P2pOrderStatus;
    use App\Support\P2p\P2pAmount;
@endphp

<section class="space-y-5">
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
                    {{ __('P2P trading') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __(':side orders', ['side' => $side === 'selling' ? __('Selling') : __('Buying')]) }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Track wallet holds, crypto transfers, and order status.') }}</p>
            </div>
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('P2P order actions') }}">
                @if ($side === 'buying')
                    <a href="{{ route('p2p.market') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Browse offers') }}</a>
                    <a href="{{ route('merchant.p2p.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Selling orders') }}</a>
                @else
                    <a href="{{ route('merchant.p2p.ads') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Manage sell offers') }}</a>
                    <a href="{{ route('p2p.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Buying orders') }}</a>
                @endif
            </nav>
        </div>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-wallet.stat :label="__('All orders')" :value="number_format($orderTotal)" icon="shopping-bag" tone="primary" />
        @foreach ([
            [P2pOrderStatus::AwaitingCrypto, 'clock', 'warning'],
            [P2pOrderStatus::CryptoSent, 'arrow-up-right', 'info'],
            [P2pOrderStatus::Disputed, 'exclamation-triangle', 'danger'],
        ] as [$statusCard, $icon, $tone])
            <x-wallet.stat
                wire:key="p2p-count-{{ $statusCard->value }}"
                :label="$statusCard->label()"
                :value="number_format((int) ($counts[$statusCard->value] ?? 0))"
                :icon="$icon"
                :tone="$tone"
            />
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-3.5 sm:px-4">
        <label class="min-w-52">
            <span class="sr-only">{{ __('Filter orders by status') }}</span>
            <select wire:model.live="status" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                @endforeach
            </select>
        </label>
        <p class="text-xs font-semibold text-muted">{{ trans_choice(':count order|:count orders', $orders->total(), ['count' => number_format($orders->total())]) }}</p>
    </div>

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="status,gotoPage,nextPage,previousPage">
        @forelse ($orders as $order)
            @php($orderStatus = $order->status)
            <article wire:key="p2p-order-{{ $order->id }}" class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-extrabold text-txt">{{ $order->asset_symbol }} · {{ $order->network?->name ?? $order->network_code }}</h2>
                            <span class="rounded-full bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ $orderStatus->label() }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ __('Order :reference · :date', ['reference' => $order->reference, 'date' => $order->created_at->format('M j, Y H:i')]) }}</p>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-right text-xs">
                        <dt class="text-muted">{{ __('Crypto') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ P2pAmount::crypto($order->quantity, (int) ($order->asset?->decimals ?? 6)) }} {{ $order->asset_symbol }}</dd>
                        <dt class="text-muted">{{ __('Fiat total') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ $order->fiat_currency }} {{ P2pAmount::fiat($order->fiat_amount, (int) ($fiatDecimals[$order->fiat_currency] ?? 2)) }}</dd>
                    </dl>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                    <p class="text-xs text-muted">
                        @if ($side === 'buying')
                            {{ __('Merchant') }}: <span class="font-bold text-txt">{{ $order->merchant?->display_name ?? __('Merchant') }}</span>
                        @else
                            {{ __('Buyer') }}: <span class="font-bold text-txt">{{ $order->buyer?->name ?? __('Buyer') }}</span>
                        @endif
                    </p>
                    <a href="{{ route($side === 'selling' ? 'merchant.p2p.order' : 'p2p.order', ['reference' => $order->reference]) }}" wire:navigate class="inline-flex min-h-10 items-center rounded-xl border border-line bg-surface px-4 text-xs font-bold text-txt hover:border-primary">{{ __('View order') }}</a>
                </div>
            </article>
        @empty
            <x-ui.empty-state
                icon="shopping-bag"
                :title="__('No orders found')"
                :text="__('Orders will appear here after a buyer places an offer-backed order.')"
            >
                <x-slot:action>
                    @if ($side === 'buying')
                        <a href="{{ route('p2p.market') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">{{ __('Browse offers') }}</a>
                    @else
                        <a href="{{ route('merchant.p2p.ads') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover">{{ __('Manage sell offers') }}</a>
                    @endif
                </x-slot:action>
            </x-ui.empty-state>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <nav class="flex items-center justify-between gap-3" aria-label="{{ __('Page navigation') }}">
            <button type="button" wire:click="previousPage" @disabled($orders->onFirstPage()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Previous') }}</button>
            <p class="text-sm font-semibold text-muted">{{ __('Page :current of :last', ['current' => $orders->currentPage(), 'last' => $orders->lastPage()]) }}</p>
            <button type="button" wire:click="nextPage" @disabled(! $orders->hasMorePages()) class="inline-flex h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt hover:border-primary disabled:cursor-not-allowed disabled:opacity-40">{{ __('Next') }}</button>
        </nav>
    @endif
</section>
