<x-layouts::app :title="__('Deposit :ref', ['ref' => $deposit->provider_reference])">
    <div
        class="mx-auto max-w-5xl space-y-5"
        x-data="{
            status: @js($deposit->status), url: @js($statusUrl), poll: @js(! $present['final']), n: 0, stopped: false,
            init() { if (this.poll) { this.loop(); } },
            destroy() { this.stopped = true; },
            async loop() {
                while (!this.stopped) {
                    await new Promise(r => setTimeout(r, this.n < 20 ? 3000 : 8000));
                    this.n++;
                    if (this.n > 120) { this.stopped = true; break; }
                    if (document.hidden) { continue; }
                    try {
                        const r = await fetch(this.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                        if (r.ok) { const d = await r.json(); if (d.status !== this.status) { window.location.reload(); return; } }
                    } catch (e) {}
                }
            }
        }"
    >
        <a href="{{ route('wallet.deposit.history') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-muted transition hover:border-primary/40 hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            <x-lucide-arrow-left class="size-4" /> {{ __('All deposits') }}
        </a>

        <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-live="polite">
            <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(17rem,0.7fr)]">
                <div class="flex items-start gap-4 p-5 sm:gap-5 sm:p-7">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl {{ \App\Support\Deposits\DepositPresenter::toneClass($present['tone']) }} sm:size-16" aria-hidden="true">
                        <x-dynamic-component :component="'lucide-'.$present['icon']" class="size-7 sm:size-8" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-muted">{{ __('Deposit status') }}</span>
                            <x-deposit.status-badge :status="$deposit->status" />
                        </div>
                        <p class="mt-3 text-xs font-bold uppercase tracking-wider text-muted">{{ __('Wallet credit') }}</p>
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-txt tabular-nums sm:text-4xl">{{ \App\Support\Deposits\DepositPresenter::walletCredit($deposit) }}</h1>
                        <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ $present['message'] }}</p>
                    </div>
                </div>

                <div class="border-t border-line bg-line/20 p-5 sm:p-7 lg:border-l lg:border-t-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('Payment reference') }}</p>
                    <p class="mt-2 break-all rounded-xl border border-line bg-surface px-3 py-2.5 font-mono text-xs font-semibold text-txt sm:text-sm">{{ $deposit->provider_reference }}</p>

                    <div class="mt-4 grid gap-2">
                        @if ($checkoutUrl)
                            <a href="{{ $checkoutUrl }}" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <x-lucide-lock class="size-4" /> {{ __('Continue to payment') }}
                            </a>
                        @endif
                        @if (in_array($deposit->status, ['failed', 'expired'], true))
                            <a href="{{ route('wallet.deposit.index', ['currency' => $deposit->currency_code]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                {{ __('Try again') }}
                            </a>
                        @endif
                        @if ($walletUrl)
                            <a href="{{ $walletUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-surface px-4 py-2.5 text-sm font-bold text-txt transition hover:border-primary/50 hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ __('Back to wallet') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="deposit-details-title">
            <div class="border-b border-line px-5 py-4 sm:px-6">
                <h2 id="deposit-details-title" class="text-sm font-extrabold text-txt">{{ __('Transaction details') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('A breakdown of this deposit and its payment information.') }}</p>
            </div>
            <div class="grid sm:grid-cols-2">
                <div class="p-5 sm:border-r sm:border-line sm:p-6">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('Amount breakdown') }}</h3>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Added to your wallet') }}</dt><dd class="text-right font-semibold tabular-nums text-txt">{{ \App\Support\Deposits\DepositPresenter::walletCredit($deposit) }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Deposit amount') }}</dt><dd class="text-right font-semibold tabular-nums text-txt">{{ \App\Support\Deposits\DepositPresenter::money($deposit->requested_amount, (string) $deposit->currency_code) }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Processing fee') }}</dt><dd class="text-right font-semibold tabular-nums text-txt">{{ \App\Support\Deposits\DepositPresenter::money($deposit->fee_amount, (string) $deposit->currency_code) }}</dd></div>
                        <div class="flex justify-between gap-4 rounded-xl border border-line bg-line/20 px-3 py-3"><dt class="font-bold text-txt">{{ __('Total to pay') }}</dt><dd class="text-right font-extrabold tabular-nums text-txt">{{ \App\Support\Deposits\DepositPresenter::money(\Brick\Math\BigDecimal::of((string) $deposit->requested_amount)->plus((string) $deposit->fee_amount), (string) $deposit->currency_code) }}</dd></div>
                    </dl>
                </div>
                <div class="border-t border-line p-5 sm:border-t-0 sm:p-6">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('Payment details') }}</h3>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Payment method') }}</dt><dd class="text-right font-semibold text-txt">{{ $deposit->paymentGateway?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Started') }}</dt><dd class="text-right text-txt">{{ $deposit->created_at->translatedFormat('j M Y, H:i') }}</dd></div>
                        @if (! $present['final'] && $deposit->expires_at)
                            <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Expires') }}</dt><dd class="text-right text-txt">{{ $deposit->expires_at->diffForHumans() }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>
        </section>

        @if ($manualTransfer)
            <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="bank-transfer-title">
                <div class="border-b border-line px-5 py-4 sm:px-6">
                    <h2 id="bank-transfer-title" class="text-sm font-extrabold text-txt">{{ __('Bank transfer instructions') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Transfer the exact amount shown above, then submit proof of payment for review.') }}</p>
                </div>
                <div class="space-y-5 p-5 sm:p-6">
                    <div class="whitespace-pre-line rounded-2xl border border-line bg-line/20 p-4 text-sm leading-relaxed text-txt">{{ $manualTransfer['instructions'] }}</div>

                    @if ($manualTransfer['canUploadProof'])
                        <form method="POST" action="{{ route('wallet.deposit.manual-proof', ['deposit' => $deposit->uuid]) }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            @csrf
                            <label class="grid gap-2 text-sm font-semibold text-txt">
                                {{ __('Payment receipt or transfer proof') }}
                                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required class="block w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-txt file:mr-3 file:rounded-lg file:border-0 file:bg-line/30 file:px-3 file:py-2 file:text-xs file:font-bold file:text-txt focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <span class="text-xs font-normal text-muted">{{ __('JPG, PNG, or PDF. Maximum file size: 5 MB.') }}</span>
                            </label>
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <x-lucide-upload class="size-4" /> {{ __('Submit proof') }}
                            </button>
                        </form>
                    @elseif ($manualTransfer['proofSubmitted'])
                        <p class="flex items-start gap-2 rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm leading-relaxed text-txt">
                            <x-lucide-clock-3 class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
                            <span>{{ __('Your transfer proof has been received and is awaiting review. Your wallet will be credited after the transfer is approved.') }}</span>
                        </p>
                    @endif
                </div>
            </section>
        @endif

        @if ($deposit->paymentGateway?->driver === 'braintree' && $deposit->status === 'awaiting_payment' && $deposit->expires_at?->isFuture())
            <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="card-payment-title">
                <div class="border-b border-line px-5 py-4 sm:px-6">
                    <h2 id="card-payment-title" class="text-sm font-extrabold text-txt">{{ __('Pay by card') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Your card details are securely collected by Braintree and are not stored by us.') }}</p>
                </div>
                <div class="p-5 sm:p-6">
                    @if ($braintreeError)
                        <p role="alert" class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300">{{ $braintreeError }}</p>
                    @elseif ($braintreeClientToken)
                        <form
                            id="braintree-card-form"
                            data-client-token="{{ $braintreeClientToken }}"
                            data-charge-url="{{ route('wallet.deposit.braintree.charge', ['deposit' => $deposit->uuid]) }}"
                            class="grid gap-4"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="grid gap-2 text-sm font-semibold text-txt sm:col-span-2">
                                    {{ __('Card number') }}
                                    <span id="braintree-card-number" class="min-h-11 rounded-xl border border-line bg-surface px-3 py-3 text-sm"></span>
                                </label>
                                <label class="grid gap-2 text-sm font-semibold text-txt">
                                    {{ __('Expiration date') }}
                                    <span id="braintree-card-expiry" class="min-h-11 rounded-xl border border-line bg-surface px-3 py-3 text-sm"></span>
                                </label>
                                <label class="grid gap-2 text-sm font-semibold text-txt">
                                    {{ __('Security code') }}
                                    <span id="braintree-card-cvv" class="min-h-11 rounded-xl border border-line bg-surface px-3 py-3 text-sm"></span>
                                </label>
                            </div>
                            <p id="braintree-card-error" role="alert" class="hidden rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300"></p>
                            <button id="braintree-card-submit" type="submit" disabled class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <x-lucide-lock class="size-4" /> {{ __('Pay securely') }}
                            </button>
                        </form>
                    @else
                        <p role="alert" class="rounded-xl border border-line bg-line/20 px-4 py-3 text-sm text-muted">{{ __('Card payments are temporarily unavailable. Please try again later.') }}</p>
                    @endif
                </div>
            </section>
        @endif

        <p class="flex items-start gap-2 rounded-2xl border border-line bg-surface px-4 py-3 text-[11px] leading-relaxed text-muted">
            <x-lucide-info class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
            <span>{{ $present['final'] ? __('Keep the reference above if you need to contact support.') : __('Your wallet is credited only after the payment provider confirms the payment to us. Keep the reference above if you need to contact support.') }}</span>
        </p>

@if ($braintreeClientToken)
    @push('scripts')
        <script src="https://js.braintreegateway.com/web/3.129.0/js/client.min.js"></script>
        <script src="https://js.braintreegateway.com/web/3.129.0/js/hosted-fields.min.js"></script>
        <script>
            (() => {
                const form = document.getElementById('braintree-card-form');
                const submit = document.getElementById('braintree-card-submit');
                const error = document.getElementById('braintree-card-error');

                if (!form || !submit || !error) {
                    return;
                }

                const showError = (message) => {
                    error.textContent = message;
                    error.classList.remove('hidden');
                };

                const setup = async () => {
                    const client = await braintree.client.create({ authorization: form.dataset.clientToken });
                    const hostedFields = await braintree.hostedFields.create({
                        client,
                        styles: {
                            input: { 'font-size': '16px', color: '#18181b' },
                            'input.invalid': { color: '#b91c1c' },
                            'input.valid': { color: '#15803d' },
                        },
                        fields: {
                            number: { selector: '#braintree-card-number', placeholder: '•••• •••• •••• ••••' },
                            expirationDate: { selector: '#braintree-card-expiry', placeholder: 'MM / YY' },
                            cvv: { selector: '#braintree-card-cvv', placeholder: 'CVV' },
                        },
                    });

                    submit.disabled = false;
                    form.addEventListener('submit', async (event) => {
                        event.preventDefault();
                        submit.disabled = true;
                        error.classList.add('hidden');
                        submit.textContent = @js(__('Processing payment…'));

                        try {
                            const { nonce } = await hostedFields.tokenize();
                            const response = await fetch(form.dataset.chargeUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': @js(csrf_token()),
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: JSON.stringify({ nonce }),
                            });
                            const result = await response.json();

                            if (!response.ok) {
                                throw new Error(result.message || @js(__('Card payments are temporarily unavailable. Please try again later.')));
                            }

                            window.location.reload();
                        } catch (exception) {
                            showError(exception instanceof Error ? exception.message : @js(__('Card payments are temporarily unavailable. Please try again later.')));
                            submit.disabled = false;
                            submit.textContent = @js(__('Pay securely'));
                        }
                    });
                };

                setup().catch(() => {
                    showError(@js(__('Card payments are temporarily unavailable. Please try again later.')));
                });
            })();
        </script>
    @endpush
@endif
    </div>
</x-layouts::app>