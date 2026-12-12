<div class="flex flex-col gap-5">
    <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft sm:flex sm:items-end sm:justify-between sm:gap-6 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>

        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                <span class="grid size-5 place-items-center rounded-md bg-white/15" aria-hidden="true">
                    <flux:icon.wallet class="size-3.5" />
                </span>
                {{ __('Bill payments') }}
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ __('Pay bills with confidence') }}</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                {{ __('Choose a country and an available service, confirm the account details, then review the full price before paying.') }}
            </p>
        </div>

        <div class="relative mt-5 inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 text-sm font-bold text-white sm:mt-0">
            <flux:icon.shield-check variant="outline" class="size-5" />
            {{ __('Secure wallet checkout') }}
        </div>
    </header>

    @unless ($this->checkoutEnabled)
        <x-ui.alert variant="warning" :title="__('Bill payments are not available yet')">
            {{ __('Live bill services will appear after a provider, country coverage, pricing, and checkout have been verified.') }}
        </x-ui.alert>
    @endunless

    @if ($errors->has('checkout'))
        <x-ui.alert variant="danger" :title="__('Payment could not be started')">
            {{ $errors->first('checkout') }}
        </x-ui.alert>
    @endif

    @if ($recentReference !== '')
        <x-ui.alert variant="success" :title="__('Your payment is being processed')">
            {{ __('Order reference: :reference. We will update its status below after the provider confirms the result.', ['reference' => $recentReference]) }}
        </x-ui.alert>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)] lg:items-start">
        <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="bill-form-title">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                    <span class="text-sm font-black">01</span>
                </span>
                <div>
                    <h2 id="bill-form-title" class="text-base font-extrabold tracking-tight">{{ __('Choose a bill service') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('Only services available for your selected country are shown.') }}</p>
                </div>
            </div>

            @if ($countries !== [])
                <form wire:submit="purchase" class="mt-5 flex flex-col gap-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Country') }}</flux:label>
                            <flux:select wire:model.live="countryId" placeholder="{{ __('Choose a country') }}">
                                <flux:select.option value="">{{ __('Choose a country') }}</flux:select.option>
                                @foreach ($countries as $country)
                                    <flux:select.option wire:key="bill-country-{{ $country['id'] }}" value="{{ $country['id'] }}">
                                        {{ $country['flag'] }} {{ $country['name'] }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="countryId" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Service') }}</flux:label>
                            <flux:select wire:model.live="service" placeholder="{{ __('Choose a service') }}" :disabled="$this->services === []">
                                <flux:select.option value="">{{ __('Choose a service') }}</flux:select.option>
                                @foreach ($this->services as $billService)
                                    <flux:select.option wire:key="bill-service-{{ $billService->value }}" value="{{ $billService->value }}">
                                        {{ $billService->label() }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="service" />
                        </flux:field>
                    </div>

                    <flux:field>
                        <flux:label>{{ __('Biller or product') }}</flux:label>
                        <flux:select wire:model.live="productId" placeholder="{{ __('Choose a biller') }}" :disabled="$this->products->isEmpty()">
                            <flux:select.option value="">{{ __('Choose a biller') }}</flux:select.option>
                            @foreach ($this->products as $product)
                                <flux:select.option wire:key="bill-product-{{ $product->id }}" value="{{ $product->id }}">
                                    {{ $product->biller_name }} — {{ $product->name }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="productId" />
                    </flux:field>

                    @if ($this->selectedProduct)
                        <div class="grid gap-4 sm:grid-cols-2">
                            @if ($this->selectedProduct->amount_type->value === 'fixed')
                                <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                                    <p class="text-xs font-bold text-muted">{{ __('Bill amount') }}</p>
                                    <p class="mt-1 text-lg font-extrabold tabular-nums text-txt">
                                        {{ \App\Support\Marketplace\MoneyFormatter::format($this->selectedProduct->fixed_amount, $this->selectedProduct->currency_code) }}
                                    </p>
                                </div>
                            @else
                                <flux:field>
                                    <flux:label>{{ __('Amount') }}</flux:label>
                                    <flux:input type="number" min="0" step="any" wire:model.live.debounce.300ms="amount" placeholder="{{ __('Enter an amount') }}" />
                                    @if ($this->selectedProduct->minimum_amount || $this->selectedProduct->maximum_amount)
                                        <p class="text-xs text-muted">
                                            {{ __('Range: :minimum to :maximum', [
                                                            'minimum' => $this->selectedProduct->minimum_amount ?? __('No minimum'),
                                                            'maximum' => $this->selectedProduct->maximum_amount ?? __('Any'),
                                            ]) }}
                                        </p>
                                    @endif
                                    <flux:error name="amount" />
                                </flux:field>
                            @endif

                            @foreach ($this->customerFields as $field)
                                <flux:field wire:key="bill-field-{{ $field['name'] }}">
                                    <flux:label>{{ $field['label'] }}</flux:label>
                                    <flux:input
                                        :type="$field['type'] === 'email' ? 'email' : ($field['type'] === 'phone' ? 'tel' : 'text')"
                                        wire:model="customerData.{{ $field['name'] }}"
                                        maxlength="255"
                                        autocomplete="off"
                                        :required="$field['required']"
                                    />
                                    <flux:error name="customerData.{{ $field['name'] }}" />
                                </flux:field>
                            @endforeach
                        </div>

                        @if ($this->selectedProduct->requires_validation)
                            <x-ui.alert variant="info">
                                {{ __('The provider will verify the customer details before your wallet is charged.') }}
                            </x-ui.alert>
                        @endif
                    @endif

                    <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-bold text-muted">{{ __('Total to pay') }}</span>
                            <span class="text-xl font-extrabold tabular-nums text-txt">
                                {{ $this->priceQuote ? \App\Support\Marketplace\MoneyFormatter::format($this->priceQuote->total, $this->priceQuote->currencyCode) : '—' }}
                            </span>
                        </div>
                        @if ($this->priceQuote)
                            <div class="mt-3 flex items-center justify-between gap-3 border-t border-line pt-3 text-xs">
                                <span class="text-muted">{{ __('Bill amount') }}</span>
                                <span class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($this->priceQuote->amount, $this->priceQuote->currencyCode) }}</span>
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-3 text-xs">
                                <span class="text-muted">{{ __('Service and processing fees') }}</span>
                                <span class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($this->priceQuote->feeAmount, $this->priceQuote->currencyCode) }}</span>
                            </div>
                        @endif
                    </div>

                    <flux:button
                        type="submit"
                        variant="primary"
                        class="w-full"
                        :disabled="! $this->checkoutEnabled || ! $this->priceQuote"
                        wire:loading.attr="disabled"
                        wire:target="purchase"
                    >
                        {{ __('Pay bill securely') }}
                    </flux:button>
                </form>
            @else
                <div class="mt-5 rounded-2xl border border-dashed border-line bg-surface-2/50 px-5 py-8 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface text-muted">
                        <flux:icon.globe-alt variant="outline" class="size-6" />
                    </span>
                    <h3 class="mt-3 text-sm font-extrabold">{{ __('Verified bill services will appear here') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-muted">
                        {{ __('We will show billers only when their provider, country, and pricing are configured and ready for checkout.') }}
                    </p>
                </div>
            @endif
        </section>

        <aside class="flex flex-col gap-4">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="bill-safety-title">
                <h2 id="bill-safety-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <flux:icon.shield-check variant="outline" class="size-5 text-primary" />
                    {{ __('Payment protection') }}
                </h2>
                <ul class="mt-4 flex flex-col gap-3 text-sm leading-relaxed text-muted">
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>{{ __('The total is shown before you confirm payment.') }}</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>{{ __('Customer details are encrypted and masked in your order history.') }}</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>{{ __('If a provider response is unclear, we check the same transaction instead of charging again.') }}</span>
                    </li>
                </ul>
            </section>

            <x-ui.alert variant="warning" :title="__('Check the account details')">
                {{ __('Make sure the meter, subscriber, or customer number is correct. Some completed bill payments cannot be reversed by the provider.') }}
            </x-ui.alert>
        </aside>
    </div>

    <section class="flex flex-col gap-4" aria-labelledby="bill-orders-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="bill-orders-title" class="text-base font-extrabold tracking-tight">{{ __('Your bill payments') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Recent payments and their provider status.') }}</p>
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-3xl border border-line bg-surface px-5 py-10 text-center shadow-soft">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted">
                    <flux:icon.shield-check variant="outline" class="size-7" />
                </span>
                <h3 class="mt-4 text-sm font-extrabold">{{ __('No bill payments yet') }}</h3>
                <p class="mt-1.5 text-xs text-muted">{{ __('Your completed and in-progress bill payments will appear here.') }}</p>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($orders as $order)
                    <article wire:key="bill-order-{{ $order['reference'] }}" class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
                        <header class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                                <flux:icon.shield-check variant="outline" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-extrabold">{{ $order['biller'] }}</p>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $order['product'] }}</p>
                                <p class="mt-1 truncate font-mono text-[11px] text-muted">{{ $order['reference'] }}</p>
                            </div>
                            <span @class([
                                'shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-extrabold',
                                $order['status']['classes'],
                            ])>{{ $order['status']['label'] }}</span>
                        </header>

                        <dl class="flex items-center justify-between gap-3 border-t border-line pt-3 text-xs">
                            <div>
                                <dt class="text-muted">{{ __('Paid') }}</dt>
                                <dd class="mt-0.5 font-extrabold tabular-nums text-txt">{{ $order['paid'] }}</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-muted">{{ __('Placed') }}</dt>
                                <dd class="mt-0.5 font-semibold text-txt">{{ $order['created'] }}</dd>
                            </div>
                        </dl>
                    </article>
                @endforeach
            </div>

            @if ($orders->hasPages())
                <div>{{ $orders->links() }}</div>
            @endif
        @endif
    </section>
</div>
