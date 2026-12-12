@php
    $layout = $viewerIsBuyer ? config('marketplace.layouts.member') : 'layouts::app';
    $status = $giftCardOrder?->effectiveStatus();
    $delivery = $order->deliveries->first();
    $formattedCardAmount = $giftCardOrder
        ? \App\Support\Marketplace\MoneyFormatter::format($giftCardOrder->card_amount, $giftCardOrder->card_currency)
        : null;
@endphp

<x-dynamic-component :component="$layout" :title="__('Gift-card order :number', ['number' => $order->order_number])">
    <main class="space-y-5">
        <a href="{{ route($viewerIsBuyer ? 'giftcards.orders' : 'seller.giftcards.orders') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-bold text-primary hover:underline">
            <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
            {{ __('Back to gift-card orders') }}
        </a>

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif
        @if ($error)
            <x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
        @endif
        @error('order')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror
        @error('delivery')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover p-5 text-white shadow-soft sm:p-7">
            <div class="pointer-events-none absolute -right-20 top-1/2 hidden size-72 -translate-y-1/2 sm:block" aria-hidden="true">
                <div class="absolute inset-0 rounded-full border border-white/25"></div>
                <div class="absolute inset-6 rounded-full border border-white/20"></div>
                <div class="absolute inset-12 rounded-full border border-white/15"></div>
            </div>
            <div class="pointer-events-none absolute -right-16 top-1/2 size-48 -translate-y-1/2 rounded-full bg-white/10 blur-3xl sm:hidden" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-white/70">{{ __('Gift-card order') }} · {{ $order->order_number }}</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $giftCardOrder?->brand_name }} {{ __('gift card') }}</h1>
                    <p class="mt-2 text-sm text-white/80">
                        @if ($formattedCardAmount)
                            {{ $formattedCardAmount }} · {{ $giftCardOrder?->card_type?->label() }}
                            @if ($giftCardOrder?->card_region) · {{ $giftCardOrder->card_region }} @endif
                        @endif
                    </p>
                </div>
                @if ($status)
                    <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-extrabold text-white">{{ $status->label() }}</span>
                @endif
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-line bg-surface p-5">
                <h2 class="text-[11px] font-extrabold uppercase tracking-wider text-muted">{{ __('Order summary') }}</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Seller') }}</dt><dd class="text-right font-bold text-txt">{{ $order->seller?->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Rate') }}</dt><dd class="text-right font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($giftCardOrder?->rate ?? '0', $giftCardOrder?->pay_currency ?? $order->currency_code) }} / {{ $giftCardOrder?->card_currency }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Total paid') }}</dt><dd class="text-right font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $order->currency_code) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Placed') }}</dt><dd class="text-right font-semibold text-txt">{{ $order->created_at?->format('M j, Y H:i') }}</dd></div>
                    @if ($giftCardOrder?->auto_release_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Auto-release') }}</dt><dd class="text-right font-semibold text-txt">{{ $giftCardOrder->auto_release_at->format('M j, Y H:i') }}</dd></div>
                    @endif
                </dl>
            </div>
            <div class="rounded-2xl border border-line bg-surface p-5">
                <h2 class="text-[11px] font-extrabold uppercase tracking-wider text-muted">{{ __('Payment protection') }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('Your payment is held until you confirm the delivered card. The seller does not receive the funds before completion.') }}</p>
                @if ($giftCardOrder?->meta['terms'] ?? null)
                    <div class="mt-4 border-t border-line pt-3">
                        <h3 class="text-xs font-bold text-txt">{{ __('Offer terms') }}</h3>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-muted">{{ $giftCardOrder->meta['terms'] }}</p>
                    </div>
                @endif
            </div>
        </section>

        @if ($viewerIsBuyer && is_array($deliveryDetails))
            <section class="space-y-3 rounded-2xl border border-success/25 bg-success/5 p-5" aria-labelledby="gift-card-details-title">
                <div class="flex items-start gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-success/10 text-success"><x-heroicon-o-lock-open class="size-5" aria-hidden="true" /></span>
                    <div>
                        <h2 id="gift-card-details-title" class="text-sm font-extrabold text-txt">{{ __('Gift-card details revealed') }}</h2>
                        <p class="mt-1 text-xs text-muted">{{ __('These details are shown only to you. Keep them private.') }}</p>
                    </div>
                </div>
                <dl class="grid gap-3 sm:grid-cols-2">
                    @foreach ($deliveryDetails as $key => $value)
                        <div class="rounded-xl border border-line bg-surface p-3">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __(str_replace('_', ' ', $key)) }}</dt>
                            <dd class="mt-1 break-all whitespace-pre-wrap font-mono text-sm font-bold text-txt">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($order->status === \App\Enums\OrderStatus::Paid && ! $delivery && ! $viewerIsBuyer)
            <form method="POST" action="{{ route('giftcards.order.deliver', ['uuid' => $order->uuid]) }}" class="space-y-4 rounded-2xl border border-line bg-surface p-5">
                @csrf
                <div>
                    <h2 class="text-base font-extrabold text-txt">{{ __('Deliver the gift card') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('The details are encrypted before storage and can only be revealed by the buyer.') }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block"><span class="text-xs font-bold text-txt">{{ __('Card code') }}</span><input name="code" maxlength="500" autocomplete="off" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt"></label>
                    <label class="block"><span class="text-xs font-bold text-txt">{{ __('PIN (optional)') }}</span><input name="pin" maxlength="100" autocomplete="off" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt"></label>
                    <label class="block"><span class="text-xs font-bold text-txt">{{ __('Serial number (optional)') }}</span><input name="serial" maxlength="200" autocomplete="off" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt"></label>
                </div>
                <label class="block"><span class="text-xs font-bold text-txt">{{ __('Instructions or redemption link (optional)') }}</span><textarea name="instructions" rows="3" maxlength="2000" class="mt-1 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm text-txt"></textarea></label>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground">{{ __('Deliver securely') }}</button>
            </form>
        @endif

        @if ($viewerIsBuyer && $order->status === \App\Enums\OrderStatus::Delivered && $delivery)
            <div class="rounded-2xl border border-warning/25 bg-warning/5 p-5">
                <h2 class="text-sm font-extrabold text-txt">{{ __('Check the card before you complete the order') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Reveal the code, check it with the issuer, and confirm only when the card works. Your confirmation releases the held payment to the seller.') }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @unless (is_array($deliveryDetails))
                        <form method="POST" action="{{ route('giftcards.order.reveal', ['uuid' => $order->uuid]) }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt">{{ __('Reveal card details') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('giftcards.order.confirm', ['uuid' => $order->uuid]) }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-success px-4 text-sm font-extrabold text-white">{{ __('Card works — complete order') }}</button>
                        </form>
                    @endunless
                </div>
            </div>
        @endif

        @if (in_array($order->status, [\App\Enums\OrderStatus::Paid], true) && ! $delivery)
            <div
                x-data="{ cancelDialogOpen: {{ $errors->has('reason') ? 'true' : 'false' }} }"
                x-on:keydown.escape.window="cancelDialogOpen = false"
                class="flex flex-col gap-4 rounded-2xl border border-danger/15 bg-danger/5 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-danger/10 text-danger" aria-hidden="true">
                        <x-heroicon-o-x-circle class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-txt">{{ __('Need to cancel this order?') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('The buyer will receive the held payment back. Review your reason before confirming.') }}</p>
                    </div>
                </div>
                <button type="button" x-on:click="cancelDialogOpen = true" aria-haspopup="dialog" aria-controls="gift-card-cancel-dialog" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-danger/25 bg-surface px-4 text-sm font-extrabold text-danger transition hover:border-danger/40 hover:bg-danger/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/30 sm:w-auto">
                    {{ __('Cancel order') }}
                </button>

                <div id="gift-card-cancel-dialog" x-cloak x-show="cancelDialogOpen" x-transition.opacity class="fixed inset-0 z-[120] flex min-h-dvh items-end justify-center bg-black/55 backdrop-blur-md sm:items-center sm:p-4" role="presentation">
                    <button type="button" x-on:click="cancelDialogOpen = false" class="absolute inset-0 cursor-default" aria-label="{{ __('Close cancellation dialog') }}"></button>
                    <section
                        x-show="cancelDialogOpen"
                        x-trap.noscroll.inert="cancelDialogOpen"
                        x-transition
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="gift-card-cancel-title"
                        class="relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl"
                    >
                        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-5 py-4">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-danger/10 text-danger" aria-hidden="true">
                                    <x-heroicon-o-exclamation-triangle class="size-5" />
                                </span>
                                <div class="min-w-0">
                                    <h2 id="gift-card-cancel-title" class="text-base font-extrabold text-txt">{{ __('Cancel this order?') }}</h2>
                                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('The held payment will be returned to the buyer. This action cannot be undone.') }}</p>
                                </div>
                            </div>
                            <button type="button" x-on:click="cancelDialogOpen = false" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                                <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                            </button>
                        </header>

                        <form method="POST" action="{{ route('giftcards.order.cancel', ['uuid' => $order->uuid]) }}" class="flex min-h-0 flex-1 flex-col">
                            @csrf
                            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5">
                                <div class="rounded-xl border border-danger/15 bg-danger/5 p-3.5">
                                    <p class="text-xs font-semibold leading-relaxed text-txt">{{ __('Only cancel if you cannot deliver this gift card. The buyer will be notified with the reason you provide.') }}</p>
                                </div>
                                <label class="block">
                                    <span class="block text-xs font-bold text-txt">{{ __('Cancellation reason') }}</span>
                                    <span class="mt-1 block text-xs text-muted">{{ __('This reason will be shared with the buyer.') }}</span>
                                    <textarea name="reason" maxlength="300" required rows="3" class="mt-2 w-full resize-y rounded-xl border border-line bg-surface px-3.5 py-3 text-sm text-txt outline-none transition placeholder:text-muted focus:border-danger focus:ring-2 focus:ring-danger/20">{{ old('reason', __('Unable to fulfill this order')) }}</textarea>
                                    @error('reason')
                                        <span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>
                                    @enderror
                                </label>
                            </div>
                            <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-line bg-surface-2 p-4 sm:flex-row sm:justify-end">
                                <button type="button" x-on:click="cancelDialogOpen = false" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt transition hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30">{{ __('Keep order') }}</button>
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-danger px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-danger/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/40">{{ __('Confirm cancellation and refund') }}</button>
                            </footer>
                        </form>
                    </section>
                </div>
            </div>
        @endif
    </main>
</x-dynamic-component>
