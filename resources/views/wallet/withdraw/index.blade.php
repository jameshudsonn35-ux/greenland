@php($businessWorkspace = $businessWorkspace ?? false)

<x-layouts::app :title="$businessWorkspace ? __('Business payouts') : __('Withdraw funds')">
    <div class="mx-auto w-full space-y-6">

        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ $businessWorkspace ? __('Business payouts') : __('Withdraw funds') }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $businessWorkspace ? __('Request a payout from your available wallet balance to your bank account or mobile money.') : __('Send money from your wallet to your bank account or mobile money.') }}
                </p>
            </div>
            <a href="{{ $businessWorkspace ? route('seller.payouts.history') : route('wallet.withdraw.history') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2 text-sm font-semibold text-txt transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary">
                <x-lucide-clock class="size-4" /> {{ $businessWorkspace ? __('Payout history') : __('Withdrawal history') }}
            </a>
        </header>

        @if ($sandbox && $open)
            <x-ui.alert variant="warning" :title="__('Test mode.')">
                {{ __('No real money is sent in this mode.') }}
            </x-ui.alert>
        @endif

        @if (! $open)
            <x-ui.empty-state icon="lock" :title="__('Withdrawals are paused')" :text="__('Withdrawals are switched off right now. Your money is safe in your wallet. Please check back soon.')" />
        @elseif ($currencies === [])
            <x-ui.empty-state icon="lock" :title="__('No withdrawal method is available')" :text="__('There is no way to withdraw from your wallet at the moment. Please check back soon or contact support.')" />
        @else
            <div
                x-data="{
                    cfg: @js($config),
                    accountId: null, amount: '', quote: null, loading: false, submitting: false,
                    error: '', payError: '', password: '', key: '', keySig: '', timer: null, seq: 0,
                    showAdd: false, adding: false, addError: '', removing: null, removePw: '', busy: false, bankPick: '',
                    form: { channel: 'bank', country_code: '', currency_code: '', bank_name: '', bank_code: '', account_number: '', account_holder_name: '', password: '' },
                    init() {
                        const a = this.cfg.accounts.find(x => x.usable && x.is_default) || this.cfg.accounts.find(x => x.usable);
                        this.accountId = a ? a.id : null;
                        this.form.country_code = this.cfg.defaultCountry;
                        this.form.currency_code = Object.keys(this.cfg.currencies)[0] || '';
                        this.form.account_holder_name = this.cfg.userName || '';
                        this.showAdd = this.cfg.accounts.length === 0;
                        this.$watch('amount', () => this.requote());
                        this.$watch('accountId', () => { this.amount = ''; this.requote(); });
                    },
                    get account() { return this.cfg.accounts.find(a => a.id === this.accountId) || null; },
                    get info() { return this.account ? (this.cfg.currencies[this.account.currency] || null) : null; },
                    get symbol() { return this.info ? this.info.symbol : ''; },
                    get decimals() { return this.info ? this.info.decimals : 2; },
                    get banksFor() { return this.cfg.banks[this.form.country_code] || []; },
                    get canSubmit() { return !!this.quote && !this.loading && !this.submitting && !this.error && this.password.length > 0; },
                    pick(id) { this.accountId = id; },
                    useAll() { if (this.info && this.info.all) { this.amount = this.info.all; } },
                    sanitize() {
                        let v = String(this.amount).replace(/[^0-9.]/g, '');
                        const p = v.split('.');
                        if (p.length > 1) { v = p[0] + '.' + p.slice(1).join('').slice(0, this.decimals); }
                        this.amount = v.slice(0, 20);
                    },
                    newKey() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)); },
                    async send(url, body) {
                        const ctl = new AbortController();
                        const t = setTimeout(() => ctl.abort(), 20000);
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
                        if (!this.account || amt === '' || isNaN(Number(amt)) || Number(amt) <= 0) { this.loading = false; return; }
                        this.loading = true;
                        this.timer = setTimeout(async () => {
                            try {
                                const r = await this.send(this.cfg.urls.quote, { account_id: this.accountId, amount: amt });
                                if (id !== this.seq) { return; }
                                if (r.ok) { this.quote = r.data.quote; } else { this.error = r.message; }
                            } catch (e) {
                                if (id !== this.seq) { return; }
                                this.error = e.name === 'AbortError' ? this.cfg.t.timeout : this.cfg.t.network;
                                this.$dispatch('toast', { type: 'error', message: this.error });
                            } finally { if (id === this.seq) { this.loading = false; } }
                        }, 350);
                    },
                    async submit() {
                        if (!this.canSubmit) { return; }
                        this.submitting = true; this.payError = '';
                        const sig = this.accountId + '|' + this.amount;
                        if (!this.key || sig !== this.keySig) { this.key = this.newKey(); this.keySig = sig; }
                        try {
                            const r = await this.send(this.cfg.urls.store, { account_id: this.accountId, amount: this.amount, password: this.password, client_key: this.key });
                            if (r.ok && r.data.redirect) { window.location.assign(r.data.redirect); return; }
                            this.payError = r.message; this.password = ''; this.key = '';
                            this.$dispatch('toast', { type: 'error', message: r.message });
                        } catch (e) {
                            const m = e.name === 'AbortError' ? this.cfg.t.submitTimeout : this.cfg.t.network;
                            this.payError = m;
                            this.$dispatch('toast', { type: 'error', message: m, sticky: true });
                        }
                        this.submitting = false;
                    },
                    pickBank() {
                        const b = this.banksFor.find(x => x.code === this.bankPick);
                        this.form.bank_name = b ? b.name : '';
                        this.form.bank_code = b ? b.code : '';
                    },
                    async addAccount() {
                        if (this.adding) { return; }
                        this.adding = true; this.addError = '';
                        try {
                            const r = await this.send(this.cfg.urls.accountStore, this.form);
                            if (r.ok) { window.location.reload(); return; }
                            this.addError = r.message; this.form.password = '';
                            this.$dispatch('toast', { type: 'error', message: r.message });
                        } catch (e) {
                            this.addError = e.name === 'AbortError' ? this.cfg.t.timeout : this.cfg.t.network;
                            this.$dispatch('toast', { type: 'error', message: this.addError });
                        }
                        this.adding = false;
                    },
                    async makeDefault(a) {
                        if (this.busy) { return; }
                        this.busy = true;
                        try {
                            const r = await this.send(a.urls.default, {});
                            if (r.ok) { window.location.reload(); return; }
                            this.$dispatch('toast', { type: 'error', message: r.message });
                        } catch (e) { this.$dispatch('toast', { type: 'error', message: this.cfg.t.network }); }
                        this.busy = false;
                    },
                    async removeAccount(a) {
                        if (this.busy || this.removePw === '') { return; }
                        this.busy = true;
                        try {
                            const r = await this.send(a.urls.remove, { password: this.removePw });
                            if (r.ok) { window.location.reload(); return; }
                            this.removePw = '';
                            this.$dispatch('toast', { type: 'error', message: r.message });
                        } catch (e) { this.$dispatch('toast', { type: 'error', message: this.cfg.t.network }); }
                        this.busy = false;
                    }
                }"
                x-on:pageshow.window="submitting = false"
                class="grid min-w-0 grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]"
            >
                {{-- ───────── Left: account and amount ───────── --}}
                <div class="min-w-0 space-y-5">

                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="wd-account-title">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="wd-account-title" class="text-sm font-extrabold text-txt">{{ __('1. Pay out to') }}</h2>
                            <button type="button" x-on:click="showAdd = ! showAdd" class="inline-flex items-center gap-1.5 rounded-xl border border-line px-3 py-1.5 text-xs font-bold text-txt transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary">
                                <x-lucide-plus class="size-3.5" /> {{ __('Add payout account') }}
                            </button>
                        </div>

                        @if ($accounts === [])
                            <p class="mt-4 rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">{{ __('You have no payout account yet. Add one below. We verify new accounts before you can withdraw to them.') }}</p>
                        @else
                            <div class="mt-4 grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-labelledby="wd-account-title">
                                @foreach ($accounts as $a)
                                    <div wire:key="acc-{{ $a['id'] }}" class="min-w-0 rounded-2xl border transition"
                                        :class="accountId === {{ $a['id'] }} ? 'border-primary bg-primary-soft ring-1 ring-primary/30' : 'border-line bg-surface'">
                                        <button type="button" role="radio" @disabled(! $a['usable'])
                                            x-on:click="pick({{ $a['id'] }})" :aria-checked="accountId === {{ $a['id'] }} ? 'true' : 'false'"
                                            class="flex w-full min-w-0 items-start gap-3 p-4 text-left focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60">
                                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary ring-1 ring-line" aria-hidden="true">
                                                @if ($a['channel'] === 'bank') <x-lucide-landmark class="size-5" /> @else <x-lucide-smartphone class="size-5" /> @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-extrabold text-txt">{{ $a['masked'] }}</span>
                                                <span class="mt-0.5 block truncate text-[11px] text-muted">{{ $a['holder'] }}</span>
                                                <span class="mt-2 flex flex-wrap items-center gap-1.5">
                                                    <span class="rounded-full bg-line/40 px-2 py-0.5 text-[10px] font-bold text-txt">{{ $a['currency'] }}</span>
                                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ \App\Support\Withdrawals\WithdrawalPresenter::toneClass($a['status_tone']) }}">{{ $a['status_label'] }}</span>
                                                    @if ($a['is_default'])
                                                        <span class="rounded-full bg-primary-soft px-2 py-0.5 text-[10px] font-bold text-primary">{{ __('Default') }}</span>
                                                    @endif
                                                </span>
                                                @if ($a['reason'])
                                                    <span class="mt-2 block text-[11px] leading-snug text-amber-700 dark:text-amber-400">{{ $a['reason'] }}</span>
                                                @endif
                                            </span>
                                        </button>

                                        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line px-4 py-2 text-[11px] font-semibold">
                                            @unless ($a['is_default'])
                                                <button type="button" x-on:click="makeDefault(cfg.accounts.find(x => x.id === {{ $a['id'] }}))" class="text-muted transition hover:text-txt focus-visible:outline-2 focus-visible:outline-primary">{{ __('Make default') }}</button>
                                            @endunless
                                            <button type="button" x-on:click="removing = (removing === {{ $a['id'] }} ? null : {{ $a['id'] }}); removePw = ''" class="inline-flex items-center gap-1 text-red-600 transition hover:opacity-80 focus-visible:outline-2 focus-visible:outline-primary dark:text-red-400">
                                                <x-lucide-trash-2 class="size-3.5" /> {{ __('Remove') }}
                                            </button>
                                        </div>

                                        <div x-show="removing === {{ $a['id'] }}" x-cloak class="space-y-2 border-t border-line p-4">
                                            <label for="rm-{{ $a['id'] }}" class="block text-[11px] font-bold text-txt">{{ __('Enter your password to remove this account') }}</label>
                                            <div class="flex gap-2">
                                                <input id="rm-{{ $a['id'] }}" type="password" autocomplete="current-password" x-model="removePw"
                                                    class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                                <button type="button" x-on:click="removeAccount(cfg.accounts.find(x => x.id === {{ $a['id'] }}))" :disabled="busy || removePw === ''"
                                                    class="rounded-xl bg-red-600 px-3 py-2 text-xs font-bold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">{{ __('Remove') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Add account --}}
                        <div x-show="showAdd" x-cloak class="mt-5 rounded-2xl border border-line bg-line/20 p-4" role="group" aria-labelledby="wd-add-title">
                            <h3 id="wd-add-title" class="text-sm font-extrabold text-txt">{{ __('Add a payout account') }}</h3>
                            <p class="mt-1 text-[11px] leading-relaxed text-muted">
                                {{ __('We verify every new account. For your security you can withdraw to it :h hours after it is added and verified.', ['h' => $coolingHours]) }}
                            </p>

                            <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <div>
                                    <label for="wd-channel" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Type') }}</label>
                                    <select id="wd-channel" x-model="form.channel" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <template x-for="c in cfg.channels" :key="c.value"><option :value="c.value" x-text="c.label"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label for="wd-currency" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Currency') }}</label>
                                    <select id="wd-currency" x-model="form.currency_code" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <template x-for="code in Object.keys(cfg.currencies)" :key="code"><option :value="code" x-text="code"></option></template>
                                    </select>
                                </div>
                                <div>
                                    <label for="wd-country" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Country of the account') }}</label>
                                    <select id="wd-country" x-model="form.country_code" x-on:change="bankPick = ''; form.bank_name = ''; form.bank_code = ''" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <template x-for="c in cfg.countries" :key="c.code"><option :value="c.code" x-text="c.name"></option></template>
                                    </select>
                                </div>

                                <div x-show="form.channel === 'bank' && banksFor.length > 0">
                                    <label for="wd-bank-pick" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Bank') }}</label>
                                    <select id="wd-bank-pick" x-model="bankPick" x-on:change="pickBank()" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                        <option value="">{{ __('Choose your bank') }}</option>
                                        <template x-for="b in banksFor" :key="b.code"><option :value="b.code" x-text="b.name"></option></template>
                                    </select>
                                </div>
                                <div x-show="!(form.channel === 'bank' && banksFor.length > 0)">
                                    <label for="wd-bank-name" class="mb-1.5 block text-xs font-bold text-txt" x-text="form.channel === 'bank' ? @js(__('Bank name')) : @js(__('Mobile money provider'))"></label>
                                    <input id="wd-bank-name" type="text" maxlength="80" x-model="form.bank_name" autocomplete="off" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                </div>
                                <div x-show="form.channel === 'bank' && banksFor.length === 0">
                                    <label for="wd-bank-code" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Bank code') }}</label>
                                    <input id="wd-bank-code" type="text" maxlength="20" x-model="form.bank_code" autocomplete="off" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm uppercase text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                </div>

                                <div>
                                    <label for="wd-number" class="mb-1.5 block text-xs font-bold text-txt" x-text="form.channel === 'bank' ? @js(__('Account number')) : @js(__('Phone number with country code'))"></label>
                                    <input id="wd-number" type="text" inputmode="numeric" maxlength="40" x-model="form.account_number" autocomplete="off" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm tabular-nums text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="wd-holder" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Account holder name') }}</label>
                                    <input id="wd-holder" type="text" maxlength="80" x-model="form.account_holder_name" autocomplete="off" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    <p class="mt-1.5 text-[11px] text-muted">{{ __('Use the name exactly as it appears at the bank. Payouts only go to accounts in your own name.') }}</p>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="wd-add-pw" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Your password') }}</label>
                                    <input id="wd-add-pw" type="password" autocomplete="current-password" x-model="form.password" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                </div>
                            </div>

                            <p x-show="addError" x-cloak x-text="addError" role="alert" class="mt-3 rounded-2xl bg-red-500/10 p-3 text-xs font-semibold leading-relaxed text-red-600 dark:text-red-400"></p>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <button type="button" x-on:click="addAccount()" :disabled="adding || form.password === ''"
                                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                                    <x-lucide-plus class="size-4" /> <span x-text="adding ? @js(__('Adding…')) : @js(__('Add account'))"></span>
                                </button>
                                <button type="button" x-on:click="showAdd = false" class="rounded-xl border border-line px-4 py-2.5 text-sm font-semibold text-txt hover:border-primary/50">{{ __('Cancel') }}</button>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="wd-amount-title">
                        <h2 id="wd-amount-title" class="text-sm font-extrabold text-txt">{{ __('2. How much do you want to withdraw?') }}</h2>

                        <p x-show="!account" class="mt-4 rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">{{ __('Choose a verified payout account above to continue.') }}</p>

                        <div x-show="account" x-cloak class="mt-4">
                            <label for="wd-amount" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Amount to take from your wallet') }}</label>
                            <div class="flex items-center gap-3 rounded-2xl border border-line bg-surface px-4 py-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20" :class="error ? '!border-red-500/60' : ''">
                                <span class="select-none text-xl font-bold text-muted" x-text="symbol" aria-hidden="true"></span>
                                <input id="wd-amount" type="text" inputmode="decimal" autocomplete="off" placeholder="0.00" x-model="amount" x-on:input="sanitize()" aria-describedby="wd-hint wd-error"
                                    class="min-w-0 flex-1 bg-transparent py-2 text-2xl font-extrabold tabular-nums text-txt outline-none placeholder:text-muted/50">
                                <span class="shrink-0 text-xs font-bold text-muted" x-text="account ? account.currency : ''"></span>
                            </div>

                            <p id="wd-hint" class="mt-2 text-[11px] text-muted" x-show="info" x-cloak>
                                <span x-text="@js(__('Available')) + ' ' + (info ? info.available_label : '')"></span>
                                <span x-text="' · ' + @js(__('Minimum')) + ' ' + (info ? info.min_label : '')"></span>
                                <span x-text="' · ' + @js(__('Maximum')) + ' ' + (info ? info.max_label : '')"></span>
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" x-on:click="useAll()" :disabled="!info || !info.all"
                                    class="rounded-full border border-line px-3.5 py-1.5 text-xs font-bold text-txt transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50">
                                    {{ __('Withdraw all') }}
                                </button>
                            </div>

                            <p class="mt-4 flex gap-2.5 rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">
                                <x-lucide-info class="mt-0.5 size-4 shrink-0 text-primary" />
                                <span>{{ __('You are paid in the currency of your payout account, from your balance in that same currency. Converting between currencies is not available yet.') }}</span>
                            </p>
                        </div>
                    </section>

                    @if ($recent->isNotEmpty())
                        <section aria-labelledby="wd-recent">
                            <div class="mb-2 flex items-center justify-between">
                                <h2 id="wd-recent" class="text-xs font-extrabold uppercase tracking-wider text-muted">{{ __('Recent withdrawals') }}</h2>
                                <a href="{{ $businessWorkspace ? route('seller.payouts.history') : route('wallet.withdraw.history') }}" class="text-xs font-bold text-primary hover:underline">{{ __('View all') }}</a>
                            </div>
                            <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface">
                                @foreach ($recent as $r)
                                    <li>
                                        <a href="{{ $businessWorkspace ? route('seller.payouts.show', ['withdrawal' => $r->uuid]) : route('wallet.withdraw.show', ['withdrawal' => $r->uuid]) }}" class="flex items-center gap-3 px-4 py-3 transition hover:bg-line/20 focus-visible:outline-2 focus-visible:outline-primary">
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-bold tabular-nums text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($r->requested_amount, (string) $r->currency_code) }}</span>
                                                <span class="block truncate text-[11px] text-muted">{{ \Illuminate\Support\Carbon::parse($r->created_at)->translatedFormat('j M, H:i') }}</span>
                                            </span>
                                            <x-withdraw.status-badge :status="$r->status" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>

                {{-- ───────── Right: summary ───────── --}}
                <aside class="min-w-0 lg:sticky lg:top-24" aria-label="{{ __('Withdrawal summary') }}">
                    <div class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
                        <div class="border-b border-line px-5 py-4">
                            <h2 class="text-[11px] font-bold uppercase tracking-wider text-muted">{{ __('Summary') }}</h2>
                            <p class="mt-0.5 truncate text-sm font-bold text-txt" x-text="quote ? quote.account : @js(__('Choose an account and an amount'))"></p>
                        </div>

                        <div class="space-y-4 p-5">
                            <p x-show="!quote && !loading && !error" class="rounded-2xl bg-line/30 p-3.5 text-xs leading-relaxed text-muted">
                                {{ __('Enter an amount to see exactly what you will receive. The fee, if any, is taken from the amount you withdraw.') }}
                            </p>

                            <div x-show="loading" x-cloak class="space-y-3" aria-hidden="true">
                                <div class="h-4 w-3/4 rounded bg-line/40"></div>
                                <div class="h-4 w-1/2 rounded bg-line/40"></div>
                                <div class="h-8 w-full rounded bg-line/40"></div>
                            </div>

                            <dl x-show="quote && !loading" x-cloak class="space-y-3 text-sm">
                                <div class="flex items-baseline justify-between gap-3">
                                    <dt class="text-muted">{{ __('You withdraw') }}</dt>
                                    <dd class="font-bold tabular-nums text-txt" x-text="quote ? quote.amount : ''"></dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-3">
                                    <dt class="text-muted">{{ __('Withdrawal fee') }}</dt>
                                    <dd class="font-bold tabular-nums" :class="quote && quote.fee_is_zero ? 'text-emerald-600 dark:text-emerald-400' : 'text-txt'" x-text="quote ? (quote.fee_is_zero ? cfg.t.free : quote.fee) : ''"></dd>
                                </div>
                                <div class="border-t border-line pt-3">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <dt class="text-xs font-bold uppercase tracking-wider text-muted">{{ __('You receive') }}</dt>
                                        <dd class="text-2xl font-extrabold tabular-nums tracking-tight text-txt" x-text="quote ? quote.net : ''"></dd>
                                    </div>
                                </div>
                                <div class="flex items-baseline justify-between gap-3 text-xs">
                                    <dt class="text-muted">{{ __('Wallet balance after') }}</dt>
                                    <dd class="font-semibold tabular-nums text-txt" x-text="quote ? quote.remaining : ''"></dd>
                                </div>
                                <div x-show="info && info.processing_time" class="flex items-center gap-2 rounded-2xl bg-line/30 px-3 py-2 text-xs text-muted">
                                    <x-lucide-clock class="size-4 text-primary" />
                                    <span x-text="info ? info.processing_time : ''"></span>
                                </div>
                            </dl>

                            <div x-show="quote" x-cloak>
                                <label for="wd-pw" class="mb-1.5 block text-xs font-bold text-txt">{{ __('Confirm with your password') }}</label>
                                <input id="wd-pw" type="password" autocomplete="current-password" x-model="password" x-on:keydown.enter.prevent="submit()"
                                    class="w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            </div>

                            <p id="wd-error" x-show="error || payError" x-cloak x-text="error || payError" role="alert" aria-live="assertive"
                                class="rounded-2xl bg-red-500/10 p-3 text-xs font-semibold leading-relaxed text-red-600 dark:text-red-400"></p>

                            <button type="button" x-on:click="submit()" :disabled="!canSubmit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-white transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50">
                                <x-lucide-arrow-up-right class="size-4" />
                                <span x-text="submitting ? @js(__('Requesting…')) : @js(__('Request withdrawal'))"></span>
                            </button>

                            <ul class="space-y-2.5 border-t border-line pt-4 text-[11px] leading-relaxed text-muted">
                                <li class="flex gap-2"><x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />{{ __('The money is set aside from your balance as soon as you request. If we cannot send it, it goes straight back to your wallet.') }}</li>
                                <li class="flex gap-2"><x-lucide-clock class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />{{ __('Some withdrawals are reviewed for your security. You can cancel while one is in review.') }}</li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</x-layouts::app>