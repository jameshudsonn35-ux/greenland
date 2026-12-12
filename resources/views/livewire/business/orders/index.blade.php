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

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-clipboard-document-list class="size-4" aria-hidden="true" />
                    {{ __('Business order desk') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Customer orders') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Review purchases from your marketplace listings and keep each customer updated in the order conversation.') }}
                </p>
            </div>
            <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                <x-heroicon-o-shopping-bag class="size-4" aria-hidden="true" />
                {{ __('Manage listings') }}
            </a>
        </div>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Order status summary') }}">
        @foreach ([
            ['all', 'bg-primary-soft text-primary', 'clipboard-document-list'],
            ['awaiting_response', 'bg-warning-soft text-warning-ink', 'clock'],
            ['in_progress', 'bg-info-soft text-info-ink', 'arrow-path'],
            ['completed', 'bg-success-soft text-success-ink', 'check-circle'],
        ] as [$filterKey, $tone, $icon])
            <button
                type="button"
                wire:key="business-order-filter-{{ $filterKey }}"
                wire:click="filterStatus('{{ $filterKey }}')"
                aria-pressed="{{ $status === $filterKey ? 'true' : 'false' }}"
                @class([
                    'flex min-h-24 items-center gap-3 rounded-2xl border bg-surface p-4 text-left shadow-soft transition hover:border-primary/40 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary/40 ring-1 ring-primary/15' => $status === $filterKey,
                    'border-line' => $status !== $filterKey,
                ])
            >
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}">
                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" />
                </span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $filters[$filterKey]['label'] }}</span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($filters[$filterKey]['count']) }}</span>
                </span>
            </button>
        @endforeach
    </section>

    <section class="space-y-4" aria-labelledby="business-orders-list-title">
        <div class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-3.5 sm:flex-row sm:items-end sm:justify-between sm:px-4">
            <div class="min-w-0">
                <h2 id="business-orders-list-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Marketplace sales') }}</h2>
                <p class="mt-1 text-xs text-muted">
                    {{ trans_choice(':count order|:count orders', $orders->total(), ['count' => number_format($orders->total())]) }}
                </p>
            </div>
            <div class="grid gap-2 sm:min-w-[26rem] sm:grid-cols-[minmax(0,1fr)_12rem]">
                <label class="relative">
                    <span class="sr-only">{{ __('Search orders') }}</span>
                    <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Order number, customer, or listing') }}"
                        class="min-h-11 w-full rounded-xl border border-line bg-surface pl-9 pr-3 text-xs font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
                    >
                </label>
                <label>
                    <span class="sr-only">{{ __('Filter orders by status') }}</span>
                    <select wire:model.live="status" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        @foreach ($filters as $filter)
                            <option value="{{ $filter['key'] }}">{{ $filter['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        <div wire:loading.class="opacity-60" wire:target="search,status,filterStatus,clearFilters,gotoPage,nextPage,previousPage" class="space-y-3 transition-opacity">
            @forelse ($orders as $order)
                @php
                    $statusClasses = match ($order->business_status_tone) {
                        'success' => 'bg-success-soft text-success-ink',
                        'warning' => 'bg-warning-soft text-warning-ink',
                        'muted' => 'bg-surface-2 text-muted',
                        default => 'bg-info-soft text-info-ink',
                    };
                    $firstItem = $order->items->first();
                    $quantity = $order->items->sum('quantity');
                @endphp

                <article wire:key="business-customer-order-{{ $order->id }}" class="rounded-2xl border border-line bg-surface p-4 shadow-soft transition hover:border-primary/30 sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-line bg-surface-2 text-primary">
                                <x-heroicon-o-cube class="size-6" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[11px] font-semibold text-muted">{{ $order->order_number }}</span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusClasses }}">
                                        <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                        {{ $order->business_status_label }}
                                    </span>
                                </div>
                                <h3 class="mt-1 truncate text-sm font-extrabold text-txt">
                                    {{ $firstItem?->title_snapshot ?? __('Marketplace order') }}
                                    @if ($order->items->count() > 1)
                                        <span class="font-semibold text-muted">+{{ $order->items->count() - 1 }}</span>
                                    @endif
                                </h3>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-muted">
                                    <span>{{ __('Buyer: :name', ['name' => $order->buyer?->name ?? __('Customer')]) }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ trans_choice(':count item|:count items', $quantity, ['count' => number_format($quantity)]) }}</span>
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $order->created_at?->toIso8601String() }}">{{ $order->created_at?->format('M j, Y · H:i') }}</time>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3 sm:shrink-0 sm:justify-end sm:border-0 sm:pt-0">
                            <div class="sm:text-right">
                                <p class="text-base font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($order->seller_net, $order->currency_code) }}</p>
                                <p class="mt-0.5 text-[10px] font-semibold text-muted">{{ __('Your earnings') }}</p>
                            </div>
                            <a href="{{ route('seller.orders.show', ['uuid' => $order->uuid]) }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                <x-heroicon-o-chat-bubble-left-right class="size-4" aria-hidden="true" />
                                {{ __('Open order') }}
                                <span class="rounded-full bg-white/15 px-1.5 py-0.5 text-[10px] tabular-nums">{{ number_format($order->public_messages_count) }}</span>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty-state
                    icon="inbox"
                    :title="$search !== '' || $status !== 'all' ? __('No orders match these filters') : __('No customer orders yet')"
                    :text="$search !== '' || $status !== 'all'
                        ? __('Try another search or status to find the order you need.')
                        : __('Purchases from your marketplace listings will appear here. Open an order to reply to its customer.')"
                >
                    <x-slot:action>
                        @if ($search !== '' || $status !== 'all')
                            <button type="button" wire:click="clearFilters" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line px-4 text-xs font-extrabold text-txt transition hover:bg-surface-2">
                                {{ __('Clear filters') }}
                            </button>
                        @else
                            <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                                {{ __('Manage listings') }}
                            </a>
                        @endif
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </div>

        @if ($orders->hasPages())
            <div>{{ $orders->links() }}</div>
        @endif
    </section>
</div>
