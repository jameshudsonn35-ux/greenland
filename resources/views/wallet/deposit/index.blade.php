<x-layouts::app :title="__('Add funds')">
    <div class="space-y-6">

        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ __('Add funds') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Top up your wallet in a few steps. You pay on our payment partner\'s secure page.') }}</p>
            </div>
            <a href="{{ route('wallet.deposit.history') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2 text-sm font-semibold text-txt transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary">
                <x-lucide-clock class="size-4" /> {{ __('Deposit history') }}
            </a>
        </header>

        @if ($sandbox && $open)
            <x-ui.alert variant="warning" :title="__('Test mode.')">
                {{ __('Only test payment methods are available. No real money can be deposited in this mode.') }}
            </x-ui.alert>
        @endif

        @if (! $open)
            <x-ui.empty-state icon="lock" :title="__('Deposits are paused')" :text="__('Adding funds is switched off right now. Please check back soon.')" />
        @elseif ($gateways === [])
            <x-ui.empty-state icon="lock" :title="__('No payment method is available')" :text="__('There is no way to add funds to your account at the moment. Please check back soon or contact support.')" />
        @else
            <div
                x-data="{
                    cfg: @js($config),
                    gatewayId: null, currency: '', amount: '', quote: null, loading: false, paying: false,
                    error: '', payError: '', key: '', keySig: '', timer: null, fxTimer: null, seq: 0,
                    init() {
                        this.currency = this.cfg.defaultCurrency;
                        this.fixGateway();
                        this.$watch('amount', () => this.requote());
                        this.$watch('gatewayId', () => this.requote());
                        this.$watch('currency', () => { this.fixGateway(); this.requote(); });
                        this.fxTimer = setInterval(() => {
                            if (this.amount !== '' && this.gateway) { this.requote(); }
                        }, 60000);
                    },
                    destroy() { clearTimeout(this.timer); clearInterval(this.fxTimer); },
                    get gateway() { return this.cfg.gateways.find(g => g.id === this.gatewayId) || null; },
                    get info() { return this.gateway ? (this.gateway.currencies.find(c => c.code === this.currency) || null) : null; },
                    get symbol() { return this.info ? this.info.symbol : ''; },
                    get decimals() { return this.info ? this.info.decimals : 2; },
                    get quick() { return this.info ? this.info.quick : []; },
                    get balance() { return this.currency === this.cfg.home ? (this.cfg.balances[this.cfg.home] || null) : null; },
                    get canPay() { return !!this.quote && !this.loading && !this.paying && !this.error && !!this.gateway; },
                    supports(id) { const g = this.cfg.gateways.find(x => x.id === id); return !!g && g.currencies.some(c => c.code === this.currency); },
                    fixGateway() { if (!this.supports(this.gatewayId)) { const g = this.cfg.gateways.find(x => this.supports(x.id)); this.gatewayId = g ? g.id : null; } },
                    pick(id) { if (this.supports(id)) { this.gatewayId = id; } },
                    feeText(id) {
                        const g = this.cfg.gateways.find(x => x.id === id);
                        const c = g ? g.currencies.find(x => x.code === this.currency) : null;
                        if (!c) { return ''; }
                        const pct = Number(c.fee_percent) > 0 ? c.fee_percent + '%' : '';
                        const fixed = c.fixed_fee_label || '';
                        return (pct && fixed) ? pct + ' + ' + fixed : (pct || fixed || this.cfg.t.noFee);
                    },
                    sanitize() {
                        let v = String(this.amount).replace(/[^0-9.]/g, '');
                        const p = v.split('.');
                        if (p.length > 1) { v = p[0] + '.' + p.slice(1).join('').slice(0, this.decimals); }
                        this.amount = v.slice(0, 20);
                    },
                    setQuick(q) { this.amount = String(q); },
                    newKey() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)); },
                    async send(url, body) {
                        const ctl = new AbortController();
                        const t = setTimeout(() => ctl.abort(), 12000);
                        try {
                            const res = await fetch(url, {
                                method: 'POST', signal: ctl.signal, credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                                body: JSON.stringify(body)
                            });
                            let data = {};
                            try { data = await res.json(); } catch (e) { data = {}; }
                            const first = data && data.errors ? Object.values(data.errors)[0] : null;
                            const expired = res.status === 419 || res.status === 401;
                            return { ok: res.ok, status: res.status, data: data, message: expired ? this.cfg.t.session : ((first && first[0]) || data.message || this.cfg.t.generic) };
                        } finally { clearTimeout(t); }
                    },
                    requote() {
                        clearTimeout(this.timer);
                        const id = ++this.seq;
                        this.quote = null; this.error = ''; this.payError = '';
                        const amt = String(this.amount).trim();
                        if (!this.gateway || amt === '' || isNaN(Number(amt)) || Number(amt) <= 0) { this.loading = false; return; }
                        this.loading = true;
                        this.timer = setTimeout(async () => {
                            try {
                                const r = await this.send(this.cfg.urls.quote, { gateway_id: this.gatewayId, currency: this.currency, amount: amt });
                                if (id !== this.seq) { return; }
                                if (r.ok) { this.quote = r.data.quote; } else { this.error = r.message; }
                            } catch (e) {
                                if (id !== this.seq) { return; }
                                this.error = e.name === 'AbortError' ? this.cfg.t.timeout : this.cfg.t.network;
                                this.$dispatch('toast', { type: 'error', message: this.error });
                            } finally { if (id === this.seq) { this.loading = false; } }
                        }, 350);
                    },
                    async pay() {
                        if (!this.canPay) { return; }
                        this.paying = true; this.payError = '';
                        const sig = this.gatewayId + '|' + this.currency + '|' + this.amount;
                        if (!this.key || sig !== this.keySig) { this.key = this.newKey(); this.keySig = sig; }
                        try {
                            const r = await this.send(this.cfg.urls.store, { gateway_id: this.gatewayId, currency: this.currency, amount: this.amount, client_key: this.key, fx_quote_uuid: this.quote.fx_quote_uuid });
                            if (r.ok && r.data.redirect) { window.location.assign(r.data.redirect); return; }
                            this.payError = r.message; this.key = '';
                            this.$dispatch('toast', { type: 'error', message: r.message });
                        } catch (e) {
                            const m = e.name === 'AbortError' ? this.cfg.t.payTimeout : this.cfg.t.network;
                            this.payError = m;
                            this.$dispatch('toast', { type: 'error', message: m, sticky: true });
                        }
                        this.paying = false;
                    }
                }"
                x-on:pageshow.window="paying = false"
                class="grid min-w-0 grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]"
            >
                {{-- ───────── Left: amount and method ───────── --}}
                <div class="min-w-0 space-y-5">

                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="dep-amount-title">
                        <h2 id="dep-amount-title" class="text-sm font-extrabold text-txt">{{ __('1. How much do you want to add?') }}</h2>

                        <template x-if="cfg.codes.length > 1">
                            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Currency') }}">
                                <template x-for="c in cfg.codes" :key="c">
                                    <button type="button" x-on:click="currency = c" :aria-pressed="currency === c ? 'true' : 'false'"
                                        :class="currency === c ? 'border-primary bg-primary-soft text-primary' : 'border-line text-muted hover:text-txt'"
                                        class="rounded-full border px-4 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-primary" x-text="c"></button>
                                </template>
                            </div>
                        </template>

                        <div class="mt-4">
                            <label for="dep-amount" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Amount that reaches your wallet') }}</label>
                            <div class="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20"
                                :class="error ? '!border-red-500/60' : ''">
                                <span class="select-none text-xl font-bold text-muted" x-text="symbol" aria-hidden="true"></span>
                                <input id="dep-amount" type="text" inputmode="decimal" autocomplete="off" placeholder="0.00"
                                    x-model="amount" x-on:input="sanitize()" aria-describedby="dep-hint dep-error"
                                    class="min-w-0 flex-1 bg-transparent py-2 text-2xl font-extrabold tabular-nums text-txt outline-none placeholder:text-muted/50">
                                <span class="shrink-0 text-xs font-bold text-muted" x-text="currency"></span>
                            </div>

                            <p id="dep-hint" class="mt-2 text-[11px] text-muted" x-show="info" x-cloak>
                                <span x-show="info && info.min_label" x-text="@js(__('Minimum')) + ' ' + (info ? info.min_label : '')"></span>
                                <span x-show="info && info.max_label" x-text="' · ' + @js(__('Maximum')) + ' ' + (info ? info.max_label : '')"></span>
                                <span x-show="balance" x-text="' · ' + @js(__('Current balance')) + ' ' + balance"></span>
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2" x-show="quick.length" x-cloak role="group" aria-label="{{ __('Quick amounts') }}">
                                <template x-for="q in quick" :key="q">
                                    <button type="button" x-on:click="setQuick(q)"
                                        :class="Number(amount) === Number(q) ? 'border-primary bg-primary-soft text-primary' : 'border-line text-txt hover:border-primary/50'"
                                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold tabular-nums transition focus-visible:outline-2 focus-visible:outline-primary"
                                        x-text="symbol + Number(q).toLocaleString()"></button>
                                </template>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="dep-method-title">
                        <h2 id="dep-method-title" class="text-sm font-extrabold text-txt">{{ __('2. Choose how to pay') }}</h2>

                        <div class="mt-4 grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-labelledby="dep-method-title">
                            @foreach ($gateways as $g)
                                <button type="button" role="radio"
                                    x-show="supports({{ $g['id'] }})" x-cloak
                                    x-on:click="pick({{ $g['id'] }})"
                                    :aria-checked="gatewayId === {{ $g['id'] }} ? 'true' : 'false'"
                                    :class="gatewayId === {{ $g['id'] }} ? 'border-primary bg-primary-soft ring-1 ring-primary/30' : 'border-line bg-surface hover:border-primary/40'"
                                    class="relative flex w-full min-w-0 items-start gap-3 rounded-2xl border p-4 text-left transition focus-visible:outline-2 focus-visible:outline-primary">
                                    <x-deposit.gateway-logo :logo="$g['logo']" :name="$g['name']" />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="truncate text-sm font-extrabold text-txt">{{ $g['name'] }}</span>
                                            @if ($g['sandbox'])
                                                <span class="rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[9px] font-extrabold uppercase text-amber-600 dark:text-amber-400">{{ __('Test') }}</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block text-[11px] text-muted">{{ $g['description'] ?: $g['type'] }}</span>
                                        <span class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                            <span class="rounded-full bg-line/40 px-2 py-0.5 text-txt" x-text="feeText({{ $g['id'] }})"></span>
                                            @if ($g['processing_time'])
                                                <span class="inline-flex items-center gap-1 text-muted"><x-lucide-zap class="size-3" /> {{ $g['processing_time'] }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span x-show="gatewayId === {{ $g['id'] }}" x-cloak class="absolute right-3 top-3 grid size-5 place-items-center rounded-full bg-primary text-white">
                                        <x-lucide-check class="size-3.5" />
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <p x-show="gateway && gateway.instructions" x-cloak class="mt-4 flex gap-2.5 rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">
                            <x-lucide-info class="mt-0.5 size-4 shrink-0 text-primary" />
                            <span x-text="gateway ? gateway.instructions : ''"></span>
                        </p>
                    </section>

                </div>

                {{-- ───────── Right: summary ───────── --}}
                <aside class="min-w-0 lg:sticky lg:top-24" aria-label="{{ __('Payment summary') }}">
                    <div class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
                        <div class="border-b border-line px-5 py-4">
                            <h2 class="text-[11px] font-bold uppercase tracking-wider text-muted">{{ __('Summary') }}</h2>
                            <p class="mt-0.5 text-sm font-bold text-txt" x-text="gateway ? gateway.name : @js(__('Choose a payment method'))"></p>
                        </div>

                        <div class="space-y-4 p-5">
                            <p x-show="!quote && !loading && !error" class="rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">
                                {{ __('Enter an amount to see exactly what you will pay. The fee, if any, is shown before you confirm.') }}
                            </p>

                            <div x-show="loading" x-cloak class="space-y-3" aria-hidden="true">
                                <div class="h-4 w-3/4 rounded bg-line/40"></div>
                                <div class="h-4 w-1/2 rounded bg-line/40"></div>
                                <div class="h-8 w-full rounded bg-line/40"></div>
                            </div>

                            <dl x-show="quote && !loading" x-cloak class="space-y-3 text-sm">
                                <div class="flex items-baseline justify-between gap-3">
                                    <dt class="text-muted">{{ __('Added to your wallet') }}</dt>
                                    <dd class="font-extrabold tabular-nums text-txt" x-text="quote ? quote.credit : ''"></dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-3">
                                    <dt class="text-muted">{{ __('Processing fee') }}</dt>
                                    <dd class="font-bold tabular-nums" :class="quote && quote.fee_is_zero ? 'text-emerald-600 dark:text-emerald-400' : 'text-txt'"
                                        x-text="quote ? (quote.fee_is_zero ? @js(__('Free')) : quote.fee) : ''"></dd>
                                </div>
                                <div class="border-t border-line pt-3">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <dt class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('You pay') }}</dt>
                                        <dd class="text-2xl font-extrabold tabular-nums tracking-tight text-txt" x-text="quote ? quote.total : ''"></dd>
                                    </div>
                                </div>
                                <div x-show="quote && quote.processing_time" class="flex items-center gap-2 rounded-2xl bg-line/30 px-3 py-2 text-xs text-muted">
                                    <x-lucide-zap class="size-4 text-primary" />
                                    <span><span class="font-bold text-txt" x-text="quote ? quote.processing_time : ''"></span> {{ __('after payment') }}</span>
                                </div>
                            </dl>
                            <p x-show="quote && quote.exchange_rate" x-cloak class="text-xs leading-relaxed text-muted" role="note">
                                <span x-text="quote ? quote.exchange_rate : ''"></span>.
                                <span x-text="cfg.t.conversion"></span>
                            </p>

                            <p id="dep-error" x-show="error || payError" x-cloak x-text="error || payError" role="alert" aria-live="assertive"
                                class="rounded-2xl bg-red-500/10 p-3 text-xs font-semibold leading-relaxed text-red-600 dark:text-red-400"></p>

                            <button type="button" x-on:click="pay()" :disabled="!canPay"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50">
                                <x-lucide-lock class="size-4" />
                                <span x-text="paying ? @js(__('Redirecting…')) : (quote ? @js(__('Pay')) + ' ' + quote.total : @js(__('Continue to payment')))"></span>
                            </button>

                            <ul class="space-y-2.5 border-t border-line pt-4 text-[11px] leading-relaxed text-muted">
                                <li class="flex gap-2"><x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />{{ __('You pay on the payment provider\'s secure page. We never see or store your card or bank details.') }}</li>
                                <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />{{ __('Funds are added only after the provider confirms the payment to us, not when you return to this site.') }}</li>
                            </ul>
                        </div>
                    </div>
                </aside>

                @if ($recent->isNotEmpty())
                    <section class="min-w-0 lg:col-start-1 lg:row-start-2" aria-labelledby="dep-recent">
                        <div class="mb-2 flex items-center justify-between">
                            <h2 id="dep-recent" class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Recent deposits') }}</h2>
                            <a href="{{ route('wallet.deposit.history') }}" class="text-xs font-bold text-primary hover:underline">{{ __('View all') }}</a>
                        </div>
                        <ul class="grid gap-2 sm:gap-2.5">
                            @foreach ($recent as $r)
                                <li>
                                    <a href="{{ route('wallet.deposit.show', ['deposit' => $r->uuid]) }}" class="group flex min-w-0 items-center gap-3 rounded-2xl border border-line bg-surface px-3.5 py-3.5 shadow-soft transition duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:bg-primary/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:gap-4 sm:px-4">
                                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary ring-1 ring-inset ring-primary/15 transition-transform group-hover:scale-105 sm:size-12" aria-hidden="true">
                                            <x-lucide-arrow-down-left class="size-5 sm:size-[22px]" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-extrabold tabular-nums tracking-tight text-txt sm:text-base">{{ \App\Support\Deposits\DepositPresenter::walletCredit($r) }}</span>
                                            <span class="mt-0.5 block truncate text-[11px] font-medium text-muted">{{ __('Paid') }} {{ \App\Support\Deposits\DepositPresenter::money($r->requested_amount, (string) $r->currency_code) }}</span>
                                            <span class="mt-1 flex min-w-0 flex-wrap items-center gap-x-1.5 text-[10px] font-medium text-muted">
                                                <span class="max-w-28 truncate">{{ $r->paymentGateway?->name }}</span>
                                                <span class="size-1 shrink-0 rounded-full bg-muted/50" aria-hidden="true"></span>
                                                <time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->translatedFormat('j M, H:i') }}</time>
                                            </span>
                                        </span>
                                        <span class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                                            <x-deposit.status-badge :status="$r->status" />
                                            <x-lucide-chevron-right class="hidden size-4 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-primary sm:block" aria-hidden="true" />
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif
    </div>
</x-layouts::app>