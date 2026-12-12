<div>
    @if ($open && $service && $plan)
        @php
            $money = fn ($amount) => \App\Support\Marketplace\MoneyFormatter::format($amount, $plan->currency_code);
            $short = $quote ? \App\Support\Marketplace\MoneyMath::decimal($quote->total)->minus(\App\Support\Marketplace\MoneyMath::decimal($balance)) : \Brick\Math\BigDecimal::zero();
            $isShort = $short->compareTo(0) > 0;
            $color = preg_match('/^#[0-9a-f]{6}$/i', (string) $service->color) === 1 ? $service->color : '#0F766E';
            $display = $service->displayMedia();
            $steps = $copy['step_labels'];
        @endphp

        <div x-data x-trap.noscroll="true" x-on:keydown.escape.window="$wire.close()" x-on:click.self="$wire.close()" class="fixed inset-0 z-[60] flex items-end justify-center bg-black/55 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="premium-checkout-title">
            <div class="relative flex max-h-[94dvh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-surface shadow-soft sm:rounded-3xl">
                <button type="button" wire:click="close" aria-label="{{ __('Close') }}" class="absolute right-3 top-3 z-10 grid size-9 place-items-center rounded-full bg-surface/90 text-txt shadow-soft hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-heroicon-m-x-mark class="size-5" aria-hidden="true" />
                </button>

                <div class="shrink-0 border-b border-line px-5 pb-3 pt-5 sm:px-6" style="background: linear-gradient(135deg, {{ $color }}24, transparent 70%)">
                    <div class="flex items-center gap-3 pr-10">
                        <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl text-white shadow-soft" style="background-color: {{ $color }}">
                            @if ($display['type'] === 'image' && $display['url'])
                                <img src="{{ $display['url'] }}" alt="" class="size-full object-cover">
                            @elseif ($display['type'] === 'icon' && $display['icon'])
                                <x-dynamic-component :component="'heroicon-o-'.$display['icon']" class="size-6" aria-hidden="true" />
                            @elseif ($display['type'] === 'glyph' && $display['glyph'])
                                <span class="text-2xl" aria-hidden="true">{{ $display['glyph'] }}</span>
                            @else
                                <x-heroicon-o-sparkles class="size-6" aria-hidden="true" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-primary">{{ $service->category?->name ?? __('Premium') }}</div>
                            <h2 id="premium-checkout-title" class="truncate text-lg font-extrabold leading-tight text-txt">{{ $service->name }}</h2>
                        </div>
                    </div>

                    @if ($step < 4)
                        <ol class="mt-3 flex items-center gap-2 text-[11px] font-bold">
                            @foreach ($steps as $number => $label)
                                <li class="flex items-center gap-2">
                                    <button type="button" @disabled($number >= $step) wire:click="goToStep({{ $number }})" @class(['inline-flex items-center gap-1.5', 'text-primary' => $number <= $step, 'text-muted' => $number > $step])>
                                        <span @class(['grid size-5 place-items-center rounded-full text-[10px]', 'bg-primary text-primary-foreground' => $number <= $step, 'bg-surface-2 text-muted' => $number > $step])>
                                            @if ($number < $step)<x-heroicon-m-check class="size-3" aria-hidden="true" />@else{{ $number }}@endif
                                        </span>
                                        {{ $label }}
                                    </button>
                                    @if (! $loop->last)<span class="h-px w-4 bg-line" aria-hidden="true"></span>@endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                    @if ($step === 1)
                        @if ($service->description)
                            <p class="whitespace-pre-line text-sm leading-relaxed text-muted">{{ $service->description }}</p>
                        @endif

                        <fieldset class="mt-4">
                            <legend class="mb-2 text-xs font-extrabold text-txt">{{ __('Choose how long it should last') }}</legend>
                            <div class="grid gap-2.5 sm:grid-cols-2">
                                @foreach ($plans as $availablePlan)
                                    @php
                                        $selectedPlan = $availablePlan->id === $plan->id;
                                    @endphp
                                    <button type="button" wire:key="premium-plan-{{ $availablePlan->id }}" wire:click="choosePlan({{ $availablePlan->id }})" aria-pressed="{{ $selectedPlan ? 'true' : 'false' }}"
                                        @class([
                                            'relative rounded-xl border p-3.5 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                                            'border-primary bg-primary/5 ring-1 ring-primary/30' => $selectedPlan,
                                            'border-line bg-surface hover:border-primary/40' => ! $selectedPlan,
                                        ])>
                                        <span class="flex items-center gap-2">
                                            <span @class(['grid size-4 place-items-center rounded-full border', 'border-primary bg-primary text-primary-foreground' => $selectedPlan, 'border-line' => ! $selectedPlan])>
                                                @if ($selectedPlan)<x-heroicon-m-check class="size-3" aria-hidden="true" />@endif
                                            </span>
                                            <span class="text-sm font-extrabold text-txt">{{ $availablePlan->duration_label }}</span>
                                            @if ($availablePlan->is_featured)
                                                <span class="ml-auto rounded-full bg-primary-soft px-2 py-0.5 text-[10px] font-bold text-primary">{{ __('Popular') }}</span>
                                            @endif
                                        </span>
                                        <span class="mt-2 flex items-baseline gap-2">
                                            <span class="text-lg font-extrabold tabular-nums text-txt">{{ $money($availablePlan->price) }}</span>
                                            @if ($availablePlan->original_price)
                                                <span class="text-xs tabular-nums text-muted line-through">{{ $money($availablePlan->original_price) }}</span>
                                            @endif
                                        </span>
                                        @if ((float) $availablePlan->service_fee > 0)
                                            <span class="mt-0.5 block text-[11px] text-muted">{{ __('+ :fee service fee', ['fee' => $money($availablePlan->service_fee)]) }}</span>
                                        @endif
                                        @if ($availablePlan->estimated_fulfillment_minutes)
                                            <span class="mt-1 block text-[11px] text-muted">{{ __($copy['estimate_label'], ['time' => trans_choice(':count minute|:count minutes', $availablePlan->estimated_fulfillment_minutes, ['count' => $availablePlan->estimated_fulfillment_minutes])]) }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                        @error('plan')<p class="mt-2 text-xs text-danger">{{ $message }}</p>@enderror

                        @if ($plan->max_quantity > 1)
                            <div class="mt-5 flex items-center justify-between gap-3">
                                <span class="text-xs font-bold text-txt">{{ __('Quantity') }}</span>
                                <div class="inline-flex items-center rounded-xl border border-line">
                                    <button type="button" wire:click="decrementQty" @disabled($quantity <= 1) aria-label="{{ __('Decrease quantity') }}" class="grid size-10 place-items-center hover:bg-surface-2 disabled:opacity-40"><x-heroicon-m-minus class="size-4" aria-hidden="true" /></button>
                                    <span class="w-10 text-center text-sm font-bold tabular-nums">{{ $quantity }}</span>
                                    <button type="button" wire:click="incrementQty" @disabled($quantity >= $plan->max_quantity) aria-label="{{ __('Increase quantity') }}" class="grid size-10 place-items-center hover:bg-surface-2 disabled:opacity-40"><x-heroicon-m-plus class="size-4" aria-hidden="true" /></button>
                                </div>
                            </div>
                        @endif

                        @if ($service->eligibility_rules || $plan->eligibility_rules || $service->restrictions)
                            <div class="mt-5 rounded-xl border border-line bg-surface-2/60 p-3.5 text-xs">
                                <div class="flex items-center gap-2 font-bold text-txt"><x-heroicon-o-clipboard-document-check class="size-4 text-primary" aria-hidden="true" /> {{ __('Before you continue') }}</div>
                                @php
                                    $eligibilityRules = array_merge((array) $service->eligibility_rules, (array) $plan->eligibility_rules);
                                @endphp
                                @if ($eligibilityRules)
                                    <ul class="mt-2 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                                        @foreach ($eligibilityRules as $rule)<li wire:key="premium-rule-{{ $loop->index }}">{{ $rule }}</li>@endforeach
                                    </ul>
                                @endif
                                @if ($service->restrictions)<p class="mt-2 leading-relaxed text-muted">{{ $service->restrictions }}</p>@endif
                            </div>
                        @endif

                        <div class="mt-4">
                            <x-ui.alert variant="brand" icon="zap">
                                <span class="font-bold text-txt">{{ $plan->effectiveMethod()->label() }}.</span>
                                <span class="italic">{{ $copy['fulfillment_notice'] }}</span>
                            </x-ui.alert>
                        </div>
                        @if ($quoteError)
                            <div class="mt-3">
                                <x-ui.alert variant="danger">{{ $quoteError }}</x-ui.alert>
                            </div>
                        @endif
                    @endif

                    @if ($step === 2)
                        <section class="rounded-xl border border-primary/25 bg-primary/5 p-4">
                            <h3 class="flex items-center gap-2 text-sm font-extrabold text-txt"><x-heroicon-o-book-open class="size-4 text-primary" aria-hidden="true" /> {{ __('Activation guide') }}</h3>
                            @if ($guide['intro'])<p class="mt-1.5 text-xs leading-relaxed text-muted">{{ $guide['intro'] }}</p>@endif
                            @if ($guide['steps'])
                                <ol class="mt-3 space-y-3">
                                    @foreach ($guide['steps'] as $activationStep)
                                        <li wire:key="premium-step-{{ $loop->index }}" class="flex gap-3">
                                            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary text-[11px] font-extrabold text-primary-foreground">{{ $loop->iteration }}</span>
                                            <div class="min-w-0 text-xs leading-relaxed"><div class="font-bold text-txt">{{ $activationStep['title'] }}</div><div class="text-muted">{{ $activationStep['body'] }}</div></div>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </section>

                        @if ($guide['warnings'])
                            <div class="mt-3">
                                <x-ui.alert variant="warning">
                                    <ul class="space-y-1 leading-relaxed">@foreach ($guide['warnings'] as $warning)<li wire:key="premium-warning-{{ $loop->index }}" class="italic">{{ $warning }}</li>@endforeach</ul>
                                </x-ui.alert>
                            </div>
                        @endif

                        <h3 class="mb-3 mt-6 text-sm font-extrabold text-txt">{{ $copy['account_heading'] }}</h3>
                        @if ($plan->instructions)
                            <div class="mb-3">
                                <x-ui.alert variant="info">
                                    <span class="whitespace-pre-line">{{ $plan->instructions }}</span>
                                </x-ui.alert>
                            </div>
                        @endif
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($fields as $field)
                                @php
                                    $type = $field['type'];
                                    $fieldId = 'premium-field-'.$field['key'];
                                @endphp
                                <div wire:key="premium-field-{{ $plan->id }}-{{ $field['key'] }}" @class(['sm:col-span-2' => in_array($type, ['text', 'url'], true)])>
                                    <label for="{{ $fieldId }}" class="mb-1.5 block text-xs font-bold">{{ $field['label'] }} @if ($field['required'])<span class="text-danger" aria-hidden="true">*</span>@endif</label>
                                    @if ($type === 'select')
                                        <select id="{{ $fieldId }}" wire:model.blur="recipient.{{ $field['key'] }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                            <option value="">{{ __('Select…') }}</option>
                                            @foreach ((array) $field['options'] as $option)
                                                @php
                                                    $value = is_array($option) ? $option['value'] : $option;
                                                    $label = is_array($option) ? ($option['label'] ?? $option['value']) : $option;
                                                @endphp
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input id="{{ $fieldId }}" type="{{ match ($type) { 'phone' => 'tel', 'email' => 'email', 'url' => 'url', default => 'text' } }}" wire:model.blur="recipient.{{ $field['key'] }}" maxlength="{{ $field['max'] ?? 255 }}" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="{{ $field['placeholder'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    @endif
                                    @if (! empty($field['help']))<p class="mt-1.5 text-[11px] text-muted">{{ $field['help'] }}</p>@endif
                                    @error('recipient.'.$field['key'])<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                                </div>
                            @endforeach

                            @if ($regions)
                                <div>
                                    <label for="premium-region" class="mb-1.5 block text-xs font-bold">{{ $copy['region_label'] }} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <select id="premium-region" wire:model.blur="region" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="">{{ __('Select country') }}</option>
                                        @foreach ($regions as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
                                    </select>
                                    <p class="mt-1.5 text-[11px] text-muted">{{ $copy['region_help'] }}</p>
                                    @error('region')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                                </div>
                            @endif

                            <div class="sm:col-span-2">
                                <label for="premium-note" class="mb-1.5 block text-xs font-bold">{{ $copy['note_label'] }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                                <textarea id="premium-note" wire:model.blur="note" rows="2" maxlength="300" class="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ $copy['note_placeholder'] }}"></textarea>
                                @error('note')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if ($guide['checklist'])
                            <fieldset class="mt-5 rounded-xl border border-line p-4">
                                <legend class="px-1 text-xs font-extrabold text-txt">{{ __('Check before you continue') }}</legend>
                                <div class="space-y-2.5">
                                    @foreach ($guide['checklist'] as $index => $item)
                                        <label wire:key="premium-check-{{ $index }}" class="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-txt">
                                            <input type="checkbox" wire:model.live="checks.{{ $index }}" class="mt-0.5 size-4 shrink-0 rounded border-line text-primary focus:ring-primary/40">
                                            <span>{{ $item }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('checks')<p class="mt-2.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif
                    @endif

                    @if ($step === 3)
                        <div class="space-y-4">
                            @if ($quote)
                                <section class="rounded-xl border border-line p-3.5">
                                    <div class="flex items-start justify-between gap-3 text-xs">
                                        <div class="min-w-0">
                                            <div class="font-bold text-txt">{{ $service->name }} <span class="font-normal text-muted">· {{ $plan->duration_label }}@if ($quote->quantity > 1) × {{ $quote->quantity }}@endif</span></div>
                                            <div class="mt-0.5 text-[11px] text-muted">{{ $plan->effectiveMethod()->label() }}</div>
                                        </div>
                                        <button type="button" wire:click="goToStep(1)" class="shrink-0 text-[11px] font-bold text-primary hover:underline">{{ __('Edit') }}</button>
                                    </div>
                                </section>

                                <section class="rounded-xl border-2 border-primary/30 bg-primary/5 p-3.5 text-xs">
                                    <div class="mb-2 flex items-center justify-between gap-3">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-primary">{{ $copy['review_heading'] }}</span>
                                        <button type="button" wire:click="goToStep(2)" class="text-[11px] font-bold text-primary hover:underline">{{ __('Edit') }}</button>
                                    </div>
                                    <dl class="space-y-1.5">
                                        @foreach ($fields as $field)
                                            @if (($recipient[$field['key']] ?? '') !== '')
                                                <div class="flex flex-wrap justify-between gap-x-3">
                                                    <dt class="text-muted">{{ $field['label'] }}</dt>
                                                    <dd class="break-all text-sm font-extrabold text-txt">{{ $field['type'] === 'username' ? '@'.ltrim($recipient[$field['key']], '@') : $recipient[$field['key']] }}</dd>
                                                </div>
                                            @endif
                                        @endforeach
                                        @if ($region !== '' && $regions)
                                            <div class="flex justify-between gap-3"><dt class="text-muted">{{ $copy['region_review_label'] }}</dt><dd class="font-bold text-txt">{{ $regions[strtoupper($region)] ?? $region }}</dd></div>
                                        @endif
                                    </dl>
                                </section>

                                <section class="rounded-xl bg-surface-2 p-3.5 text-xs">
                                    <dl class="space-y-1.5">
                                        <div class="flex justify-between"><dt class="text-muted">{{ $plan->duration_label }} ({{ $quote->quantity }} × {{ $money($quote->unitPrice) }})</dt><dd class="tabular-nums">{{ $money($quote->subtotal) }}</dd></div>
                                        @if (\App\Support\Marketplace\MoneyMath::decimal($quote->fee)->compareTo(0) > 0)
                                            <div class="flex justify-between"><dt class="text-muted">{{ __('Service fee') }}</dt><dd class="tabular-nums">{{ $money($quote->fee) }}</dd></div>
                                        @endif
                                        <div class="flex justify-between border-t border-line pt-2 text-sm font-extrabold"><dt>{{ __('Total') }}</dt><dd class="tabular-nums">{{ $money($quote->total) }}</dd></div>
                                    </dl>
                                </section>

                                <section class="flex items-center justify-between gap-3 rounded-xl border border-line p-3.5 text-xs">
                                    <span class="inline-flex items-center gap-2 text-muted"><x-heroicon-o-wallet class="size-4" aria-hidden="true" /> {{ __('Wallet balance') }}</span>
                                    <span @class(['font-bold tabular-nums', 'text-danger' => $isShort, 'text-txt' => ! $isShort])>{{ $money($balance) }}</span>
                                </section>

                                @if ($isShort)
                                    <x-ui.alert variant="warning">
                                        <p class="leading-relaxed">
                                            {{ __('You need :amount more in your wallet to place this order.', ['amount' => $money((string) $short)]) }}
                                        </p>
                                        @if (\Illuminate\Support\Facades\Route::has('wallet'))
                                            <x-slot:actions>
                                                <a href="{{ route('wallet') }}" wire:navigate>{{ __('Add funds') }}</a>
                                            </x-slot:actions>
                                        @endif
                                    </x-ui.alert>
                                @endif

                                @if ($guide['after_order'])
                                    <section class="rounded-xl border border-line bg-surface p-3.5">
                                        <h4 class="flex items-center gap-2 text-xs font-bold text-txt"><x-heroicon-o-clock class="size-4 text-primary" aria-hidden="true" /> {{ __('What happens next') }}</h4>
                                        <ol class="mt-2.5 space-y-2">@foreach ($guide['after_order'] as $line)<li wire:key="premium-after-{{ $loop->index }}" class="flex gap-2.5 text-xs leading-relaxed text-muted"><span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">{{ $loop->iteration }}</span><span>{{ $line }}</span></li>@endforeach</ol>
                                    </section>
                                @endif

                                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line p-3.5 text-xs leading-relaxed text-txt">
                                    <input type="checkbox" wire:model.live="confirmed" class="mt-0.5 size-4 shrink-0 rounded border-line text-primary focus:ring-primary/40">
                                    <span>{{ $copy['confirm_account'] }} {{ $copy['confirm_disclaimer'] }}</span>
                                </label>
                                @error('confirmed')<p class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror

                                <p class="text-[11px] italic leading-relaxed text-muted">{{ __($copy['payment_note'], ['amount' => $money($quote->total)]) }}</p>
                            @endif

                            @if ($quoteError)
                                <x-ui.alert variant="danger">{{ $quoteError }}</x-ui.alert>
                            @endif
                            @error('order')
                                <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                            @enderror
                            @unless ($checkoutAvailable)
                                <x-ui.alert variant="warning">{{ __('Wallet checkout is temporarily unavailable for this currency.') }}</x-ui.alert>
                            @endunless
                        </div>
                    @endif

                    @if ($step === 4)
                        <div class="py-4 text-center">
                            <span class="mx-auto grid size-14 place-items-center rounded-full bg-success/10 text-success"><x-heroicon-o-check class="size-7" aria-hidden="true" /></span>
                            <h3 class="mt-4 text-lg font-extrabold text-txt">{{ __('Order placed') }}</h3>
                            <p class="mx-auto mt-1 max-w-sm text-sm text-muted">{{ $copy['order_placed'] }}</p>
                            <div class="mx-auto mt-4 inline-block rounded-xl bg-surface-2 px-4 py-2 text-xs"><span class="text-muted">{{ __('Order number') }}</span><span class="ml-2 font-extrabold tracking-wide text-txt">{{ $placedOrderNumber }}</span></div>
                        </div>
                        @if ($guide['after_order'])
                            <section class="mt-3 rounded-xl border border-line bg-surface p-3.5">
                                <h4 class="flex items-center gap-2 text-xs font-bold text-txt"><x-heroicon-o-clock class="size-4 text-primary" aria-hidden="true" /> {{ __('What happens next') }}</h4>
                                <ol class="mt-2.5 space-y-2">@foreach ($guide['after_order'] as $line)<li wire:key="premium-done-after-{{ $loop->index }}" class="flex gap-2.5 text-xs leading-relaxed text-muted"><span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">{{ $loop->iteration }}</span><span>{{ $line }}</span></li>@endforeach</ol>
                            </section>
                        @endif
                    @endif
                </div>

                <footer class="shrink-0 border-t border-line bg-surface px-5 py-4 sm:px-6">
                    @if ($step === 4)
                        <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <flux:button type="button" wire:click="close" variant="ghost" class="w-full sm:w-auto">{{ __('Done') }}</flux:button>
                            <flux:button type="button" wire:click="viewOrders" variant="primary" icon="clipboard-document-list" class="w-full sm:w-auto">{{ __('View my orders') }}</flux:button>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-muted">{{ __('Total') }}</div>
                                <div class="text-lg font-extrabold leading-tight tabular-nums text-txt">{{ $quote ? $money($quote->total) : '—' }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($step > 1)<flux:button type="button" wire:click="back" variant="ghost">{{ __('Back') }}</flux:button>@endif
                                @if ($step < 3)
                                    <flux:button type="button" wire:click="next" wire:loading.attr="disabled" wire:target="next" variant="primary" icon:trailing="arrow-right" :disabled="! $quote">
                                        {{ $step === 1 ? __('Continue') : __('Review order') }}
                                    </flux:button>
                                @else
                                    <flux:button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" variant="primary" icon="lock-closed" :disabled="! $quote || $isShort || ! $confirmed || ! $checkoutAvailable">
                                        <span wire:loading.remove wire:target="placeOrder">{{ __('Pay :amount', ['amount' => $money($quote?->total ?? '0')]) }}</span>
                                        <span wire:loading wire:target="placeOrder">{{ __('Placing order…') }}</span>
                                    </flux:button>
                                @endif
                            </div>
                        </div>
                    @endif
                </footer>
            </div>
        </div>
    @endif
</div>
