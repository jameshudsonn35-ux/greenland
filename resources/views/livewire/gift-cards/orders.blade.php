<section class="space-y-5">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9">
        <div class="pointer-events-none absolute -right-20 top-1/2 size-72 -translate-y-1/2" aria-hidden="true">
            <div class="absolute inset-0 rounded-full border border-white/25"></div>
            <div class="absolute inset-6 rounded-full border border-white/20"></div>
            <div class="absolute inset-12 rounded-full border border-white/15"></div>
        </div>
        <div class="pointer-events-none absolute -right-16 top-1/2 size-48 -translate-y-1/2 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-clipboard-document-list class="size-4" aria-hidden="true" />
                    {{ __('Gift-card order history') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white">{{ __('Your gift-card orders') }}</h1>
                <p class="mt-2 text-sm text-white/80">{{ __('Track purchases, deliveries, refunds, and seller payouts.') }}</p>
            </div>
            <a href="{{ route('giftcards.marketplace') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                {{ __('Browse gift cards') }}
                <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
            </a>
        </div>
    </header>

    @if (session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif
    @error('order')
        <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
    @enderror

    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter gift-card orders') }}">
        @foreach (['all' => __('All orders'), 'buying' => __('Buying'), 'selling' => __('Selling')] as $filter => $label)
            <button type="button" wire:click="$set('viewAs', '{{ $filter }}')" aria-pressed="{{ $viewAs === $filter ? 'true' : 'false' }}" class="min-h-10 rounded-full border border-line bg-surface px-4 text-xs font-bold text-muted transition aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary">{{ $label }}</button>
        @endforeach
    </div>

    <div class="space-y-3">
        @php
            $statusTones = [
                'success' => 'bg-success-soft text-success-ink',
                'info' => 'bg-info-soft text-info-ink',
                'warning' => 'bg-warning-soft text-warning-ink',
                'danger' => 'bg-danger-soft text-danger-ink',
                'muted' => 'bg-surface-2 text-muted',
            ];
        @endphp
        @forelse ($orders as $giftCardOrder)
            @php
                $order = $giftCardOrder->orderItem?->order;
                $isBuyer = $order && (int) $order->buyer_id === (int) $viewerId;
                $status = $giftCardOrder->effectiveStatus();
                $formattedCardAmount = \App\Support\Marketplace\MoneyFormatter::format($giftCardOrder->card_amount, $giftCardOrder->card_currency);
            @endphp
            @if ($order)
                <a wire:key="gift-card-order-{{ $giftCardOrder->id }}" href="{{ route('giftcards.order.show', ['uuid' => $order->uuid]) }}" wire:navigate class="group flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-surface p-4 shadow-soft transition hover:border-primary/40 hover:shadow-md sm:p-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-line bg-surface-2">
                            <x-heroicon-o-gift class="size-6 text-primary" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="truncate text-sm font-extrabold text-txt">{{ $giftCardOrder->brand_name }} {{ __('gift card') }}</h2>
                            <p class="mt-1 text-xs text-muted">
                                {{ $isBuyer ? __('From :name', ['name' => $order->seller?->name ?? __('seller')]) : __('To :name', ['name' => $order->buyer?->name ?? __('buyer')]) }}
                                <span aria-hidden="true">·</span>
                                {{ $formattedCardAmount }}
                            </p>
                            <p class="mt-1 text-[11px] text-muted">{{ $order->order_number }} · {{ $giftCardOrder->created_at?->format('M j, Y') }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full px-3 py-1.5 text-[11px] font-extrabold {{ $statusTones[$status->tone()] ?? $statusTones['muted'] }}">{{ $status->label() }}</span>
                        <x-heroicon-m-chevron-right class="size-4 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden="true" />
                    </div>
                </a>
            @endif
        @empty
            <x-ui.empty-state
                icon="gift"
                :title="__('No gift-card orders yet')"
                :text="__('Your purchases and sales will appear here.')"
            />
        @endforelse
    </div>
    <div>{{ $orders->links() }}</div>
</section>
