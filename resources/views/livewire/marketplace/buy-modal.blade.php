<div
    x-data
    x-effect="document.documentElement.classList.toggle('overflow-hidden', $wire.open)"
>
    <dialog
        x-ref="dlg"
        x-effect="$wire.open ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
        wire:ignore.self
        x-on:close="$wire.open && $wire.close()"
        x-on:click="if ($event.target === $refs.dlg) $wire.close()"
        aria-labelledby="buy-title"
        class="m-auto max-h-[92dvh] w-[min(94vw,32rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/55 backdrop:backdrop-blur-sm"
    >
        <div class="flex max-h-[92dvh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div>
                    <h2 id="buy-title" class="text-base font-extrabold">{{ __('Confirm your order') }}</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ __('Review everything before you continue.') }}</p>
                </div>
                <button type="button" wire:click="close" aria-label="{{ __('Close') }}" class="grid size-9 place-items-center rounded-xl text-muted hover:bg-surface-2"><flux:icon.x-mark class="size-5" /></button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5">
                @if ($quote)
                    <div class="flex items-center gap-3.5">
                        @if ($quote->imagePath && ($url = \App\Support\Marketplace\MarketplaceMedia::url($quote->imagePath)))
                            <img src="{{ $url }}" alt="" class="size-14 shrink-0 rounded-2xl border border-line object-cover">
                        @else
                            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-brand-soft text-xl font-extrabold text-primary-ink" aria-hidden="true">{{ mb_strtoupper(mb_substr($quote->title, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="line-clamp-2 text-sm font-extrabold leading-snug">{{ $quote->title }}</p>
                            @if ($quote->variantName)<p class="mt-0.5 text-xs text-muted">{{ $quote->variantName }}</p>@endif
                        </div>
                    </div>

                    @if ($variants !== [])
                        <fieldset class="space-y-2">
                            <legend class="mb-2 text-xs font-extrabold">{{ __('Option') }}</legend>
                            @foreach ($variants as $v)
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl border border-line p-3 has-checked:border-primary has-checked:bg-primary-soft">
                                    <span class="flex items-center gap-2.5 text-sm font-bold"><input type="radio" wire:model.live="variantId" value="{{ $v['id'] }}" class="accent-primary"> {{ $v['name'] }}</span>
                                    <span class="text-sm font-extrabold">{{ $v['label'] }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif

                    <div>
                        <label for="buy-qty" class="mb-2 block text-xs font-extrabold">{{ __('Quantity') }}</label>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="decrement" @disabled($quantity <= $quote->minQuantity) aria-label="{{ __('Decrease quantity') }}" class="grid size-11 place-items-center rounded-xl border border-line hover:border-primary disabled:opacity-40"><flux:icon.minus variant="mini" class="size-4" /></button>
                            <input id="buy-qty" type="number" inputmode="numeric" min="{{ $quote->minQuantity }}" max="{{ $quote->maxQuantity }}" wire:model.live.debounce.400ms="quantity" class="h-11 w-20 rounded-xl border border-line bg-surface text-center text-sm font-extrabold tabular-nums outline-none focus:border-primary">
                            <button type="button" wire:click="increment" @disabled($quantity >= $quote->maxQuantity) aria-label="{{ __('Increase quantity') }}" class="grid size-11 place-items-center rounded-xl border border-line hover:border-primary disabled:opacity-40"><flux:icon.plus variant="mini" class="size-4" /></button>
                            @if ($quote->stock !== null)<span class="ml-auto text-xs text-muted">{{ __(':n available', ['n' => number_format($quote->stock)]) }}</span>@endif
                        </div>
                    </div>

                    <dl class="space-y-2.5 rounded-2xl border border-line p-4 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">{{ trans_choice(':count item|:count items', $quote->quantity, ['count' => $quote->quantity]) }}</dt><dd class="font-bold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->subtotal, $quote->currency) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">{{ __('Service fee (:p%)', ['p' => rtrim(rtrim($quote->feePercent, '0'), '.')]) }}</dt><dd class="font-bold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->fee, $quote->currency) }}</dd></div>
                        <div class="h-px bg-line"></div>
                        <div class="flex items-baseline justify-between"><dt class="font-extrabold">{{ __('Total') }}</dt><dd class="text-lg font-extrabold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency) }}</dd></div>
                    </dl>

                    <p class="flex gap-2 text-xs text-muted"><flux:icon.lock-closed variant="mini" class="mt-0.5 size-3.5 shrink-0 text-primary" /> {{ __('You confirm payment on the next step. Your order is only held for a short time until it is paid.') }}</p>
                @endif

                @error('purchase')
                    <p class="rounded-2xl bg-danger-soft p-3 text-sm font-bold text-danger-ink" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-2 border-t border-line bg-surface-2 px-5 py-4">
                <button type="button" wire:click="close" class="h-12 flex-1 rounded-2xl border border-line bg-surface text-sm font-extrabold hover:border-primary">{{ __('Cancel') }}</button>
                <button type="button" wire:click="purchase" wire:loading.attr="disabled" wire:target="purchase" @disabled(! $quote) class="h-12 flex-1 rounded-2xl bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover disabled:opacity-60">
                    <span wire:loading.remove wire:target="purchase">{{ $quote ? __('Place order · :amount', ['amount' => \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency)]) : __('Place order') }}</span>
                    <span wire:loading wire:target="purchase">{{ __('Placing order…') }}</span>
                </button>
            </div>
        </div>
    </dialog>
</div>