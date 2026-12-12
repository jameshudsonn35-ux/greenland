@php
    use App\Support\Marketplace\MoneyFormatter;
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
                    <x-heroicon-o-clipboard-document-list class="size-3.5" aria-hidden="true" />
                    {{ __('Your activity') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __('My orders') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Keep track of purchases across Greenland services in one place.') }}</p>
            </div>
            <a href="{{ route('marketplace.index') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" />
                {{ __('Browse marketplace') }}
            </a>
        </div>
    </header>

    <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="{{ __('Filter orders by type') }}">
        @foreach ($tabs as $tabKey => $tabLabel)
            <button
                type="button"
                wire:key="order-type-{{ $tabKey }}"
                wire:click="setType('{{ $tabKey }}')"
                aria-pressed="{{ $type === $tabKey ? 'true' : 'false' }}"
                @class([
                    'shrink-0 rounded-full border px-3.5 py-2 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary bg-primary text-primary-foreground' => $type === $tabKey,
                    'border-line bg-surface text-txt hover:border-primary/40' => $type !== $tabKey,
                ])
            >
                {{ __($tabLabel) }}
            </button>
        @endforeach
    </nav>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-3.5 sm:px-4">
        <label class="min-w-52">
            <span class="sr-only">{{ __('Filter orders by status') }}</span>
            <select wire:model.live="status" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption['value'] }}">{{ $statusOption['label'] }}</option>
                @endforeach
            </select>
        </label>
        <p class="text-xs font-semibold text-muted">{{ trans_choice(':count order|:count orders', $orders->total(), ['count' => number_format($orders->total())]) }}</p>
    </div>

    <div wire:loading.class="opacity-60" wire:target="setType,status,gotoPage,nextPage,previousPage" class="space-y-3 transition-opacity">
        @forelse ($orders as $order)
            @php
                $statusClasses = match ($order->history_status_tone) {
                    'success' => 'bg-success/10 text-success',
                    'warning' => 'bg-warning/10 text-warning',
                    'danger' => 'bg-danger/10 text-danger',
                    default => 'bg-info/10 text-info',
                };
                $firstItem = $order->items->first();
                $category = $firstItem?->history_category ?? 'marketplace';
                $iconComponent = in_array($category, ['boost', 'premium'], true)
                    ? 'heroicon-o-sparkles'
                    : (in_array($category, ['gifts', 'gift_cards'], true)
                        ? 'heroicon-o-gift'
                        : 'heroicon-o-clipboard-document-list');
                $iconClasses = in_array($category, ['gifts', 'gift_cards'], true)
                    ? 'bg-warning/10 text-warning'
                    : 'bg-primary-soft text-primary';
            @endphp

            <article wire:key="order-history-{{ $order->id }}" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm transition hover:border-primary/30 hover:shadow-soft">
                <div class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $iconClasses }}">
                                <x-dynamic-component :component="$iconComponent" class="size-6" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-extrabold text-txt">{{ $order->order_number }}</h2>
                                    <span class="rounded-full bg-primary/10 px-2.5 py-1 text-[10px] font-bold text-primary">{{ __($tabs[$category] ?? 'Marketplace') }}</span>
                                </div>
                                <p class="mt-1 text-xs text-muted">{{ $order->created_at?->translatedFormat('j M Y, H:i') }} · {{ trans_choice(':count item|:count items', $order->items->count(), ['count' => number_format($order->items->count())]) }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $statusClasses }}">
                            <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                            {{ $order->history_status_label }}
                        </span>
                    </div>

                    <ul class="mt-4 divide-y divide-line rounded-xl border border-line bg-surface-2/50 px-3 sm:px-4">
                        @foreach ($order->items as $item)
                            <li wire:key="order-history-item-{{ $item->id }}" class="flex items-center justify-between gap-4 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-txt">{{ $item->title_snapshot }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-muted">
                                        <span>{{ __($tabs[$item->history_category] ?? 'Marketplace') }}</span>
                                        @if ($item->quantity > 1)
                                            <span aria-hidden="true">·</span>
                                            <span>{{ __('Quantity: :quantity', ['quantity' => number_format($item->quantity)]) }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-bold tabular-nums text-txt">{{ MoneyFormatter::format($item->line_total, $item->currency_code) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                        <span class="text-xs font-semibold text-muted">{{ __('Order total') }}</span>
                        <span class="text-base font-extrabold tabular-nums text-txt">{{ MoneyFormatter::format($order->total, $order->currency_code) }}</span>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-line bg-surface px-5 py-12 text-center sm:py-16">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary">
                    <x-heroicon-o-clipboard-document-list class="size-6" aria-hidden="true" />
                </span>
                <h2 class="mt-4 text-sm font-extrabold text-txt">{{ __('No orders found') }}</h2>
                <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-muted">
                    @if ($type === 'all')
                        {{ __('Your purchases will appear here once you place an order.') }}
                    @else
                        {{ __('Orders in :category will appear here once you place a purchase.', ['category' => __($tabs[$type] ?? 'Marketplace')]) }}
                    @endif
                </p>
                <a href="{{ route('marketplace.index') }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                    {{ __('Explore services') }}
                </a>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</section>
