<div class="space-y-4">
    @error('order')
        <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
    @enderror

    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="{{ __('Filter gift orders') }}">
        @foreach (['all' => __('All'), 'active' => __('In progress'), 'delivered' => __('Delivered'), 'closed' => __('Cancelled / issue')] as $value => $label)
            <button type="button" wire:click="setFilter('{{ $value }}')" aria-pressed="{{ $filter === $value ? 'true' : 'false' }}"
                @class([
                    'shrink-0 rounded-full border px-3.5 py-2 text-xs font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary bg-primary text-primary-foreground' => $filter === $value,
                    'border-line bg-surface text-txt hover:border-primary/40' => $filter !== $value,
                ])>{{ $label }}</button>
        @endforeach
    </div>

    <div wire:loading.class="opacity-60" wire:target="setFilter,gotoPage,nextPage,previousPage" class="space-y-3 transition">
        @forelse ($orders as $order)
            @php
                $item = $order->items->first();
                $delivery = $item?->giftDelivery;
                $display = $item?->displayMedia() ?? ['type' => 'none', 'url' => null, 'icon' => null, 'glyph' => null];
                $expanded = $selected?->id === $order->id;
                $tone = match ($delivery?->status?->tone()) {
                    'success' => 'bg-success/10 text-success',
                    'warning' => 'bg-warning/10 text-warning',
                    'danger' => 'bg-danger/10 text-danger',
                    'info' => 'bg-info/10 text-info',
                    default => 'bg-primary/10 text-primary',
                };
            @endphp

            <article wire:key="gift-order-{{ $order->id }}" class="overflow-hidden rounded-2xl border border-line bg-surface">
                <button type="button" wire:click="show({{ $order->id }})" aria-expanded="{{ $expanded ? 'true' : 'false' }}" class="flex w-full items-center gap-3 p-4 text-left transition hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40">
                    <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-soft text-primary">
                        @if ($display['type'] === 'image' && $display['url'])
                            <img src="{{ $display['url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        @elseif ($display['type'] === 'icon' && $display['icon'])
                            <x-dynamic-component :component="'heroicon-o-'.$display['icon']" class="size-6" aria-hidden="true" />
                        @else
                            <x-heroicon-o-gift class="size-6" aria-hidden="true" />
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="truncate text-sm font-extrabold text-txt">{{ $item?->title_snapshot ?? __('Gift order') }}</span>
                            <span class="text-xs text-muted">× {{ $item?->quantity ?? 1 }}</span>
                        </span>
                        <span class="mt-0.5 block truncate text-xs text-muted">{{ __('For :who', ['who' => data_get($delivery?->address_ciphertext, 'recipient_name', __('recipient'))]) }}</span>
                        <span class="mt-1 block text-[11px] text-muted">{{ $order->order_number }} · {{ $order->created_at?->translatedFormat('j M Y') }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end gap-1.5">
                        @if ($delivery?->status)
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $tone }}"><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $delivery->status->label() }}</span>
                        @else
                            <span class="rounded-full bg-warning/10 px-2.5 py-1 text-[11px] font-bold text-warning">{{ __('Processing') }}</span>
                        @endif
                        <span class="text-sm font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $order->currency_code) }}</span>
                    </span>
                </button>

                @if ($expanded && $selected)
                    @php
                        $selectedItem = $selected->items->first();
                        $selectedDelivery = $selectedItem?->giftDelivery;
                        $address = $selectedDelivery?->address_ciphertext ?? [];
                    @endphp
                    <div class="space-y-5 border-t border-line bg-surface-2/40 p-4 sm:p-5">
                        @if ($selected->status === \App\Enums\OrderStatus::Refunded)
                            <div class="flex items-start gap-3 rounded-xl bg-success/10 p-3.5 text-xs leading-relaxed text-success">
                                <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                <p>{{ __('This order was cancelled and the payment was refunded to your wallet.') }}</p>
                            </div>
                        @endif

                        <div class="grid gap-5 lg:grid-cols-2">
                            <section>
                                <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Order details') }}</h3>
                                <div class="rounded-xl border border-line bg-surface p-3.5 text-xs">
                                    <div class="font-bold text-txt">{{ $selectedItem?->title_snapshot ?? __('Gift order') }} <span class="font-normal text-muted">· {{ __('Quantity :count', ['count' => $selectedItem?->quantity ?? 1]) }}</span></div>
                                    <dl class="mt-3 space-y-1.5 border-t border-line pt-3">
                                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Order number') }}</dt><dd class="font-semibold text-txt">{{ $selected->order_number }}</dd></div>
                                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Payment') }}</dt><dd class="font-semibold text-txt">{{ __('Paid from wallet') }}</dd></div>
                                        @if ($selectedDelivery)
                                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Delivery status') }}</dt><dd class="font-semibold text-txt">{{ $selectedDelivery->status->label() }}</dd></div>
                                            @if ($selectedDelivery->tracking_number)
                                                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Tracking number') }}</dt><dd class="font-semibold text-txt">{{ $selectedDelivery->tracking_number }}</dd></div>
                                            @endif
                                            @if (is_string($selectedDelivery->tracking_url) && str_starts_with(strtolower($selectedDelivery->tracking_url), 'https://'))
                                                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Tracking') }}</dt><dd><a href="{{ $selectedDelivery->tracking_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-primary hover:underline">{{ __('Track package') }}</a></dd></div>
                                            @endif
                                        @endif
                                        <div class="flex justify-between gap-3 border-t border-line pt-2 text-sm font-extrabold"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($selected->total, $selected->currency_code) }}</dd></div>
                                    </dl>
                                </div>
                            </section>

                            <section>
                                <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Recipient and address') }}</h3>
                                <div class="rounded-xl border border-line bg-surface p-3.5 text-xs leading-relaxed">
                                    <div class="font-bold text-txt">{{ data_get($address, 'recipient_name') }}</div>
                                    <div class="text-muted">{{ data_get($address, 'recipient_phone') }}</div>
                                    <p class="mt-2 text-txt">{{ data_get($address, 'address_line') }}</p>
                                    <p class="text-muted">{{ data_get($address, 'city') }}, {{ data_get($address, 'state') }} {{ data_get($address, 'postal_code') }} · {{ $selectedDelivery?->country_code }}</p>
                                    @if (data_get($address, 'delivery_date'))
                                        <div class="mt-2 text-muted">{{ __('Preferred date: :date', ['date' => \Illuminate\Support\Carbon::parse(data_get($address, 'delivery_date'))->translatedFormat('j M Y')]) }}</div>
                                    @endif
                                    @if (data_get($address, 'from_name'))
                                        <div class="mt-2 text-muted">{{ __('From :name', ['name' => data_get($address, 'from_name')]) }}</div>
                                    @endif
                                    @if (data_get($address, 'card_message'))
                                        <blockquote class="mt-3 rounded-lg bg-primary/5 p-2.5 italic text-txt">{{ data_get($address, 'card_message') }}</blockquote>
                                    @endif
                                    @if (data_get($address, 'instructions'))
                                        <div class="mt-3">
                                            <x-ui.alert variant="warning" :title="__('Delivery instructions')">
                                                {{ data_get($address, 'instructions') }}
                                            </x-ui.alert>
                                        </div>
                                    @endif
                                    <p class="mt-3 text-[10px] text-muted">{{ __('Your address details are encrypted and visible only to you and authorized fulfillment staff.') }}</p>
                                </div>
                            </section>
                        </div>

                        <section>
                            <h3 class="mb-2 text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Delivery updates') }}</h3>
                            <ol class="space-y-3 border-l border-line pl-4">
                                @forelse ($selectedDelivery?->events ?? [] as $event)
                                    <li wire:key="gift-event-{{ $event->id }}" class="relative text-xs">
                                        <span class="absolute -left-[1.4rem] top-1 size-2.5 rounded-full border-2 border-surface bg-primary"></span>
                                        <div class="font-bold text-txt">{{ $event->status->label() }}</div>
                                        <div class="text-[11px] text-muted">{{ $event->occurred_at?->translatedFormat('j M Y, H:i') }}</div>
                                    </li>
                                @empty
                                    <li class="text-xs text-muted">{{ __('No delivery updates yet.') }}</li>
                                @endforelse
                            </ol>
                        </section>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <button type="button" wire:click="closeDetails" class="text-xs font-bold text-muted hover:text-txt">{{ __('Close details') }}</button>
                            @if ($selectedDelivery?->status?->customerCanCancel())
                                <button type="button" wire:click="cancel({{ $selected->id }})" wire:confirm="{{ __('Cancel this order? The full amount will be refunded to your wallet.') }}" wire:loading.attr="disabled" wire:target="cancel" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-danger/30 px-3 text-xs font-extrabold text-danger transition hover:bg-danger/5 disabled:opacity-50">
                                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                    {{ __('Cancel order') }}
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-line bg-surface px-6 py-14 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary-soft text-primary"><x-heroicon-o-gift class="size-6" aria-hidden="true" /></span>
                <h2 class="mt-4 text-sm font-extrabold text-txt">{{ __('No gift orders yet') }}</h2>
                <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-muted">{{ __('When you send a gift, you can follow its delivery updates here.') }}</p>
                <button type="button" wire:click="$parent.setTab('shop')" class="mt-4 text-xs font-extrabold text-primary hover:underline">{{ __('Browse gifts') }}</button>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>{{ $orders->links() }}</div>
    @endif
</div>
