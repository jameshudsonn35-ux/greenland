<div>
@if ($open && $gift)
    <div x-data x-trap.noscroll.inert="true" x-on:keydown.escape.window="$wire.close()" x-on:click.self="$wire.close()" class="fixed inset-0 z-[120] flex min-h-dvh items-end justify-center bg-black/60 backdrop-blur-sm sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="send-gift-title">
        <section class="relative flex max-h-[94dvh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-soft sm:rounded-3xl">
            <header class="flex items-center justify-between gap-4 border-b border-line px-4 py-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl bg-primary-soft text-primary">
                        @if ($gift->imageUrl())
                            <img src="{{ $gift->imageUrl() }}" alt="" class="size-full object-cover">
                        @else
                            <x-heroicon-o-gift class="size-6" aria-hidden="true" />
                        @endif
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ __('Send a gift') }}</span>
                        <span id="send-gift-title" class="block truncate text-sm font-extrabold text-txt">{{ $gift->name }}</span>
                    </span>
                </div>
                <button type="button" wire:click="close" aria-label="{{ __('Close') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-surface-2 text-txt transition hover:bg-surface-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                </button>
            </header>

            @if ($step < 4)
                <ol class="grid grid-cols-3 gap-2 border-b border-line bg-surface-2/50 px-4 py-3 sm:px-6" aria-label="{{ __('Checkout progress') }}">
                    @foreach ([__('Choose'), __('Recipient'), __('Review')] as $label)
                        <li wire:key="gift-step-{{ $loop->index }}" @class([
                            'flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-wide',
                            'text-primary' => $step === $loop->iteration,
                            'text-success' => $step > $loop->iteration,
                            'text-muted' => $step < $loop->iteration,
                        ])>
                            <span @class([
                                'grid size-6 shrink-0 place-items-center rounded-full text-[10px]',
                                'bg-primary text-primary-foreground' => $step === $loop->iteration,
                                'bg-success/10 text-success' => $step > $loop->iteration,
                                'bg-surface-3 text-muted' => $step < $loop->iteration,
                            ])>
                                @if ($step > $loop->iteration)
                                    <x-heroicon-o-check class="size-3.5" aria-hidden="true" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            {{ $label }}
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="min-h-0 flex-auto overflow-y-auto p-4 sm:p-6">
                @error('order')
                    <div class="mb-4">
                        <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                    </div>
                @enderror

                @if ($step === 1)
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-extrabold text-txt">{{ __('Make it yours') }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Choose any available options and how many you would like to send.') }}</p>
                        </div>

                        @foreach ($gift->optionGroups as $group)
                            @php
                                $selectedValueId = $selection[$group->id] ?? null;
                            @endphp
                            <fieldset wire:key="gift-option-group-{{ $group->id }}" class="space-y-2">
                                <legend class="text-xs font-extrabold text-txt">{{ $group->name }} @if ($group->is_required)<span class="text-danger">*</span>@else <span class="font-normal text-muted">({{ __('optional') }})</span>@endif</legend>
                                @if ($group->type === \App\Enums\GiftOptionType::Select)
                                    <select aria-label="{{ $group->name }}" wire:model.live="selection.{{ $group->id }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        @if (! $group->is_required)
                                            <option value="">{{ __('No selection') }}</option>
                                        @endif
                                        @foreach ($group->values->where('is_available', true) as $value)
                                            <option wire:key="gift-option-select-{{ $value->id }}" value="{{ $value->id }}">{{ $value->label }}@if ($value->price_delta_minor !== 0) · {{ \App\Support\Marketplace\MoneyFormatter::format($gift->decimalFromMinor($value->price_delta_minor), $gift->currency_code) }}@endif</option>
                                        @endforeach
                                    </select>
                                @else
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($group->values->where('is_available', true) as $value)
                                            <button type="button" wire:key="gift-option-{{ $value->id }}" wire:click="selectOption({{ $group->id }}, {{ $value->id }})" aria-pressed="{{ (int) $selectedValueId === (int) $value->id ? 'true' : 'false' }}"
                                                @class([
                                                    'inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                                                    'border-primary bg-primary/5 text-primary ring-1 ring-primary/20' => (int) $selectedValueId === (int) $value->id,
                                                    'border-line bg-surface text-txt hover:border-primary/40' => (int) $selectedValueId !== (int) $value->id,
                                                ])>
                                                @if ($group->type === \App\Enums\GiftOptionType::Swatch)
                                                    <span class="size-4 rounded-full border border-black/10" style="background-color: {{ $value->safeHex() }}" aria-hidden="true"></span>
                                                @endif
                                                {{ $value->label }}
                                                @if ($value->price_delta_minor !== 0)
                                                    <span class="text-[10px] font-semibold text-muted">+{{ \App\Support\Marketplace\MoneyFormatter::format($gift->decimalFromMinor($value->price_delta_minor), $gift->currency_code) }}</span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </fieldset>
                        @endforeach

                        @error('selection')
                            <p role="alert" class="text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror

                        <div class="flex items-center justify-between gap-4 rounded-2xl border border-line bg-surface-2/50 p-3.5">
                            <span>
                                <span class="block text-xs font-extrabold text-txt">{{ __('Quantity') }}</span>
                                <span class="text-[11px] text-muted">{{ __('Up to :count per order', ['count' => min(max(1, (int) $gift->max_per_order), $gift->stock_quantity ?? max(1, (int) $gift->max_per_order))]) }}</span>
                            </span>
                            <span class="inline-flex items-center gap-3">
                                <button type="button" wire:click="decrementQty" aria-label="{{ __('Decrease quantity') }}" class="grid size-9 place-items-center rounded-lg border border-line bg-surface text-txt hover:border-primary/40"><x-heroicon-o-minus class="size-4" aria-hidden="true" /></button>
                                <span class="min-w-5 text-center text-sm font-extrabold tabular-nums text-txt">{{ $quantity }}</span>
                                <button type="button" wire:click="incrementQty" aria-label="{{ __('Increase quantity') }}" class="grid size-9 place-items-center rounded-lg border border-line bg-surface text-txt hover:border-primary/40"><x-heroicon-o-plus class="size-4" aria-hidden="true" /></button>
                            </span>
                        </div>

                        @if ($quote)
                            <div class="rounded-2xl border border-line bg-surface p-4">
                                <div class="flex justify-between gap-4 text-xs"><span class="text-muted">{{ __('Items') }}</span><span class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->subtotal, $quote->currency) }}</span></div>
                                <div class="mt-2 flex justify-between gap-4 text-xs"><span class="text-muted">{{ __('Delivery') }}</span><span class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->deliveryFee, $quote->currency) }}</span></div>
                                <div class="mt-3 flex justify-between gap-4 border-t border-line pt-3 text-sm font-extrabold"><span class="text-txt">{{ __('Estimated total') }}</span><span class="tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency) }}</span></div>
                            </div>
                        @elseif ($quoteError)
                            <x-ui.alert variant="warning">{{ $quoteError }}</x-ui.alert>
                        @endif
                    </div>
                @elseif ($step === 2)
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-lg font-extrabold text-txt">{{ __('Where should we deliver it?') }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Add accurate details so the delivery team can reach your recipient.') }}</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('Recipient name') }} *</span>
                                <input type="text" wire:model="recipient_name" maxlength="120" autocomplete="name" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @error('recipient_name')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('Recipient phone') }} *</span>
                                <input type="tel" wire:model="recipient_phone" maxlength="40" autocomplete="tel" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @error('recipient_phone')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5 sm:col-span-2">
                                <span class="text-[11px] font-bold text-txt">{{ __('Delivery country') }} *</span>
                                <select wire:model.live="country_code" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    <option value="">{{ __('Choose a country') }}</option>
                                    @foreach ($countries as $country)
                                        <option wire:key="gift-country-{{ $country['code'] }}" value="{{ $country['code'] }}">{{ $country['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('country_code')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                                @if ($countries->isEmpty())
                                    <span class="block text-[11px] text-warning">{{ __('Delivery destinations are not available right now. Please contact support.') }}</span>
                                @endif
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('State or province') }} *</span>
                                @if ($states->isNotEmpty())
                                    <select wire:model.live="stateId" @disabled($country_code === '') class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="">{{ __('Choose a state or province') }}</option>
                                        @foreach ($states as $stateOption)
                                            <option wire:key="gift-state-{{ $stateOption['id'] }}" value="{{ $stateOption['id'] }}">{{ $stateOption['name'] }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" wire:model="state" maxlength="100" autocomplete="address-level1" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @endif
                                @error('state')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('City') }} *</span>
                                @if ($cities->isNotEmpty())
                                    <select wire:model.live="cityId" @disabled($stateId === '') class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="">{{ __('Choose a city') }}</option>
                                        @foreach ($cities as $cityOption)
                                            <option wire:key="gift-city-{{ $cityOption['id'] }}" value="{{ $cityOption['id'] }}">{{ $cityOption['name'] }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" wire:model="city" maxlength="120" autocomplete="address-level2" @disabled($states->isNotEmpty() && $stateId === '') class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @endif
                                @error('city')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('Postal code') }}</span>
                                <input type="text" wire:model="postal_code" maxlength="20" autocomplete="postal-code" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @error('postal_code')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5 sm:col-span-2">
                                <span class="text-[11px] font-bold text-txt">{{ __('Street address') }} *</span>
                                <textarea wire:model="address_line" rows="2" maxlength="500" autocomplete="street-address" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                                @error('address_line')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('Preferred delivery date') }}</span>
                                <input type="date" wire:model="delivery_date" min="{{ $minDate }}" max="{{ $maxDate }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                <span class="block text-[10px] text-muted">{{ __('Estimated delivery: :range', ['range' => $gift->deliveryRangeLabel()]) }}</span>
                                @error('delivery_date')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5">
                                <span class="text-[11px] font-bold text-txt">{{ __('From') }} *</span>
                                <input type="text" wire:model="from_name" maxlength="120" autocomplete="name" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @error('from_name')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5 sm:col-span-2">
                                <span class="text-[11px] font-bold text-txt">{{ __('Gift message') }}</span>
                                <textarea wire:model="card_message" rows="3" maxlength="300" placeholder="{{ __('Write a short personal note…') }}" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                                <span class="flex justify-between text-[10px] text-muted"><span>{{ __('Optional, up to 300 characters') }}</span><span>{{ mb_strlen($card_message) }}/300</span></span>
                                @error('card_message')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1.5 sm:col-span-2">
                                <span class="text-[11px] font-bold text-txt">{{ __('Delivery instructions') }}</span>
                                <textarea wire:model="instructions" rows="2" maxlength="500" placeholder="{{ __('Anything the delivery team should know…') }}" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                                @error('instructions')<span class="block text-[11px] text-danger">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <div class="flex items-start gap-2 rounded-xl bg-info/10 p-3 text-xs leading-relaxed text-info">
                            <x-heroicon-o-lock-closed class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <p>{{ __('The delivery address is encrypted and only shared with authorized fulfillment staff.') }}</p>
                        </div>
                    </div>
                @elseif ($step === 3)
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-lg font-extrabold text-txt">{{ __('Review your gift') }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Check the recipient and total carefully before placing your order.') }}</p>
                        </div>

                        <div class="rounded-2xl border border-line bg-surface-2/50 p-4">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Gift') }}</h3>
                            <div class="mt-2 flex items-start justify-between gap-4">
                                <div class="text-sm font-bold text-txt">{{ $gift->name }} <span class="font-normal text-muted">× {{ $quantity }}</span></div>
                                <div class="text-sm font-extrabold tabular-nums text-txt">{{ $quote ? \App\Support\Marketplace\MoneyFormatter::format($quote->subtotal, $quote->currency) : '—' }}</div>
                            </div>
                            @if ($quote && $quote->options !== [])
                                <ul class="mt-2 space-y-1 border-t border-line pt-2">
                                    @foreach ($quote->options as $option)
                                        <li wire:key="gift-review-option-{{ $loop->index }}" class="text-xs text-muted">{{ $option['group'] }}: <span class="font-semibold text-txt">{{ $option['value'] }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="rounded-2xl border border-line bg-surface p-4">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Recipient and delivery') }}</h3>
                            <p class="mt-2 text-sm font-bold text-txt">{{ $recipient_name }} <span class="font-normal text-muted">· {{ $recipient_phone }}</span></p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ $address_line }}, {{ $city }}, {{ $state }} {{ $postal_code }} · {{ $country_code }}</p>
                            @if ($delivery_date)
                                <p class="mt-2 text-xs text-muted">{{ __('Preferred date: :date', ['date' => \Illuminate\Support\Carbon::parse($delivery_date)->translatedFormat('j M Y')]) }}</p>
                            @endif
                            <p class="mt-2 text-xs text-muted">{{ __('From :name', ['name' => $from_name]) }}</p>
                            @if (trim($card_message) !== '')
                                <blockquote class="mt-3 rounded-xl bg-primary/5 p-3 text-xs italic leading-relaxed text-txt">{{ $card_message }}</blockquote>
                            @endif
                        </div>

                        @if ($quote)
                            <div class="rounded-2xl border border-line bg-surface p-4">
                                <div class="flex justify-between gap-4 text-xs"><span class="text-muted">{{ __('Items') }}</span><span class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->subtotal, $quote->currency) }}</span></div>
                                <div class="mt-2 flex justify-between gap-4 text-xs"><span class="text-muted">{{ __('Delivery') }}</span><span class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->deliveryFee, $quote->currency) }}</span></div>
                                <div class="mt-3 flex justify-between gap-4 border-t border-line pt-3 text-sm font-extrabold"><span class="text-txt">{{ __('Total to pay') }}</span><span class="tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($quote->total, $quote->currency) }}</span></div>
                                <div class="mt-3 flex justify-between gap-4 text-[11px]"><span class="text-muted">{{ __('Available wallet balance') }}</span><span class="font-bold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($balance, $gift->currency_code) }}</span></div>
                            </div>
                        @elseif ($quoteError)
                            <x-ui.alert variant="warning">{{ $quoteError }}</x-ui.alert>
                        @endif

                        @if (! $checkoutAvailable)
                            <x-ui.alert variant="warning">{{ __('Wallet checkout is temporarily unavailable. Please try again later.') }}</x-ui.alert>
                        @endif
                    </div>
                @else
                    <div class="mx-auto max-w-md py-8 text-center">
                        <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-success/10 text-success"><x-heroicon-o-check-circle class="size-9" aria-hidden="true" /></span>
                        <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-success">{{ __('Order placed') }}</p>
                        <h2 class="mt-2 text-xl font-extrabold text-txt">{{ __('Your gift is on its way') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Order :reference has been paid from your wallet. You can follow delivery updates in My orders.', ['reference' => $placedOrderNumber]) }}</p>
                        <button type="button" wire:click="viewOrders" class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                            <x-heroicon-o-clipboard-document-list class="size-4" aria-hidden="true" />
                            {{ __('View my orders') }}
                        </button>
                    </div>
                @endif
            </div>

            @if ($step < 4)
                <footer class="flex items-center justify-between gap-3 border-t border-line bg-surface px-4 py-3.5 sm:px-6">
                    <button type="button" wire:click="{{ $step === 1 ? 'close' : 'back' }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-4 text-xs font-bold text-txt transition hover:bg-surface-2">
                        @if ($step > 1)<x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />{{ __('Back') }}@else{{ __('Cancel') }}@endif
                    </button>
                    @if ($step < 3)
                        <button type="button" wire:click="next" wire:loading.attr="disabled" wire:target="next" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:opacity-50">
                            {{ __('Continue') }}
                            <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                        </button>
                    @else
                        <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" @disabled(! $checkoutAvailable || ! $quote) class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="placeOrder">{{ __('Pay and send gift') }}</span>
                            <span wire:loading wire:target="placeOrder">{{ __('Processing…') }}</span>
                            <x-heroicon-o-lock-closed class="size-4" aria-hidden="true" />
                        </button>
                    @endif
                </footer>
            @endif
        </section>
    </div>
@endif
