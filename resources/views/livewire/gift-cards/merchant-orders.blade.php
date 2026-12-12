@php
    use App\Enums\GiftCardOrderStatus;
    use App\Enums\OrderStatus;

    $statusTones = [
        'success' => 'bg-success-soft text-success-ink',
        'info' => 'bg-info-soft text-info-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'muted' => 'bg-surface-2 text-muted',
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
                    <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                    {{ __('Business gift-card selling') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Gift-card order desk') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Every purchase from your offer becomes a protected order here. Deliver the card only after payment is confirmed; the buyer checks it before funds are released to you.') }}</p>
                <nav class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('Gift-card business actions') }}">
                    <a href="{{ route('giftcards.merchant-offers') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                        <x-heroicon-o-tag class="size-4" aria-hidden="true" />
                        {{ __('Manage sell offers') }}
                    </a>
                    <a href="{{ route('seller.giftcards.profile') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Seller profile') }}</a>
                    <a href="{{ route('giftcards.marketplace') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                        {{ __('View marketplace') }}
                    </a>
                </nav>
            </div>

            <aside class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:p-5">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 text-white ring-1 ring-white/15" aria-hidden="true">
                        <x-heroicon-o-shield-check class="size-5" />
                    </span>
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-[.12em] text-white/60">{{ __('Protected fulfillment') }}</p>
                        <h2 class="mt-0.5 text-sm font-extrabold text-white">{{ __('A clear path to payout') }}</h2>
                    </div>
                </div>
                <ol class="mt-4 space-y-3 border-t border-white/15 pt-4 text-xs leading-relaxed text-white/80">
                    <li><strong class="text-white">{{ __('1. Get paid') }}</strong> · {{ __('The buyer places an order and payment is held securely.') }}</li>
                    <li><strong class="text-white">{{ __('2. Deliver') }}</strong> · {{ __('Open the order and submit the card details securely.') }}</li>
                    <li><strong class="text-white">{{ __('3. Get released') }}</strong> · {{ __('The buyer confirms the card and your payout is released.') }}</li>
                </ol>
            </aside>
        </div>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Gift-card sales summary') }}">
        @foreach ([
            ['all', __('All orders'), $totalCount, 'bg-primary-soft text-primary', 'clipboard-document-list'],
            ['awaiting_delivery', __('Awaiting delivery'), $awaitingDeliveryCount, 'bg-warning-soft text-warning-ink', 'clock'],
            ['delivered', __('Card delivered'), $deliveredCount, 'bg-info-soft text-info-ink', 'paper-airplane'],
            ['completed', __('Completed'), $completedCount, 'bg-success-soft text-success-ink', 'check-circle'],
        ] as [$filter, $label, $count, $tone, $icon])
            <button type="button" wire:key="gift-card-order-summary-{{ $filter }}" wire:click="filterStatus('{{ $filter }}')" aria-pressed="{{ $status === $filter ? 'true' : 'false' }}" @class([
                'flex min-h-24 items-center gap-3 rounded-2xl border bg-surface p-4 text-left shadow-soft transition hover:border-primary/40 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                'border-primary/40 ring-1 ring-primary/15' => $status === $filter,
                'border-line' => $status !== $filter,
            ])>
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}">
                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" />
                </span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $label }}</span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($count) }}</span>
                </span>
            </button>
        @endforeach
    </section>

    <section class="space-y-4" aria-labelledby="gift-card-order-list-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="gift-card-order-list-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Buyer orders') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ trans_choice(':count order|:count orders', $orders->total(), ['count' => number_format($orders->total())]) }}</p>
            </div>
            <label class="block min-w-48">
                <span class="sr-only">{{ __('Filter gift-card orders') }}</span>
                <select wire:model.live="status" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt">
                    <option value="all">{{ __('All orders') }}</option>
                    <option value="awaiting_delivery">{{ __('Awaiting delivery') }}</option>
                    <option value="delivered">{{ __('Card delivered') }}</option>
                    <option value="completed">{{ __('Completed') }}</option>
                    <option value="cancelled">{{ __('Cancelled or refunded') }}</option>
                    <option value="disputed">{{ __('In dispute') }}</option>
                </select>
            </label>
        </div>

        <div class="space-y-3">
            @forelse ($orders as $giftCardOrder)
                @php
                    $order = $giftCardOrder->orderItem?->order;
                    $giftCardStatus = $giftCardOrder->effectiveStatus();
                    $canDeliver = $order?->status === OrderStatus::Paid && $order->deliveries->isEmpty();
                @endphp
                @if ($order)
                    <article wire:key="business-gift-card-order-{{ $giftCardOrder->id }}" class="flex flex-col gap-4 rounded-2xl border border-line bg-surface p-4 shadow-soft sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-line bg-surface-2 text-primary">
                                <x-heroicon-o-gift class="size-6" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-extrabold text-txt">{{ $giftCardOrder->brand_name }} {{ __('gift card') }}</h3>
                                <p class="mt-1 text-xs text-muted">
                                    {{ __('Buyer: :name', ['name' => $order->buyer?->name ?? __('buyer')]) }}
                                    <span aria-hidden="true">·</span>
                                    {{ \App\Support\Marketplace\MoneyFormatter::format($giftCardOrder->card_amount, $giftCardOrder->card_currency) }}
                                </p>
                                <p class="mt-1 text-[11px] text-muted">{{ $order->order_number }} · {{ $order->created_at?->format('M j, Y') }} · {{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $order->currency_code) }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                            <span class="rounded-full px-3 py-1.5 text-[11px] font-extrabold {{ $statusTones[$giftCardStatus->tone()] ?? $statusTones['muted'] }}">{{ $giftCardStatus->label() }}</span>
                            <a href="{{ route('giftcards.order.show', ['uuid' => $order->uuid]) }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl {{ $canDeliver ? 'bg-primary text-primary-foreground hover:bg-primary-hover' : 'border border-line bg-surface text-txt hover:bg-surface-2' }} px-3.5 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ $canDeliver ? __('Deliver card') : __('Review order') }}
                                <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </article>
                @endif
            @empty
                <x-ui.empty-state
                    icon="gift"
                    :title="$status === 'all' ? __('No gift-card orders yet') : __('No orders match this filter')"
                    :text="$status === 'all' ? __('When a buyer purchases one of your offers, the order will appear here.') : __('Try another order status to see more of your sales.')"
                />
            @endforelse
        </div>

        <div>{{ $orders->links() }}</div>
    </section>
</div>
