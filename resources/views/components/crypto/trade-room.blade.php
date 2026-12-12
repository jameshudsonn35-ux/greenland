@props(['section'])

<section
    id="crypto-room"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-room-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-3xl bg-surface-2 px-5 py-10 sm:px-10 sm:py-14 lg:px-14']) }}
    x-data="{
        config: @js($section),
        initialOffer: @js($section['default_offer']),
        offer: null,
        mode: 'buy',
        role: 'buyer',
        stage: 0,
        ngn: 0,
        usdt: 0,
        tradeInputAmount: 0,
        messages: [],

        init() {
            if (this.initialOffer) this.setTrade(this.initialOffer, 'buy', 150000, false);
        },

        get counterparty() {
            return this.offer?.name ?? '';
        },

        get tradeNumber() {
            return this.config.sample_reference.replace('GL-', '#P-');
        },

        formatNumber(value, decimals = 0) {
            return Number(value).toLocaleString('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
        },

        setTrade(offer, mode, amount, scroll = true) {
            if (!offer) return;

            this.offer = offer;
            this.mode = mode === 'sell' ? 'sell' : 'buy';
            this.role = this.mode === 'buy' ? 'buyer' : 'seller';
            this.stage = 0;
            this.tradeInputAmount = Number(amount) || 0;
            this.ngn = Math.min(offer.maximum, Math.max(offer.minimum, Math.floor(
                this.mode === 'buy' ? this.tradeInputAmount : this.tradeInputAmount * offer.price,
            )));
            this.usdt = Math.floor(this.ngn * 100 / offer.price) / 100;
            this.messages = [
                { type: 'sys', text: 'Trade started. The seller’s ' + this.formatNumber(this.usdt, 2) + ' USDT is set aside for this trade (demo).' },
                { type: 'them', text: this.mode === 'buy'
                    ? 'Hi! Send the payment with the reference shown and tap “I’ve paid”.'
                    : 'Hi! I’m sending the payment now.' },
            ];

            if (scroll) {
                this.$nextTick(() => this.$el.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start',
                }));
            }
        },

        markPaid() {
            this.stage = 1;
            this.messages.push(
                { type: 'sys', text: 'Buyer marked the payment as sent.' },
                { type: 'them', text: 'Thanks, checking my account now.' },
            );
        },

        releaseCrypto() {
            this.stage = 2;
            this.messages.push({
                type: 'sys',
                text: 'Seller confirmed the payment. ' + this.formatNumber(this.usdt, 2) + ' USDT released to the buyer’s wallet.',
            });
        },

        openDispute() {
            this.stage = 3;
            this.messages.push({
                type: 'sys',
                text: 'Dispute opened. Release is frozen while we review.',
            });
        },

        resetTrade() {
            this.setTrade(this.offer ?? this.initialOffer, this.mode, this.tradeInputAmount, false);
        },

        stepDone(index) {
            if (this.stage === 2) return true;
            if (this.stage === 3) return index < 2;

            return index <= this.stage;
        },

        stepDisputed(index) {
            return this.stage === 3 && index === 2;
        },
    }"
    x-on:crypto-start-trade.window="setTrade($event.detail.offer, $event.detail.mode, $event.detail.amount)"
>
    <div class="crypto-reveal flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <h2 id="crypto-room-title" class="text-3xl font-extrabold leading-[1.06] tracking-tight text-txt sm:text-4xl lg:text-5xl">{{ $section['title'] }}</h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
        </div>

        <div class="inline-flex rounded-xl border border-line bg-surface p-1" role="group" aria-label="{{ __('View as') }}">
            <button type="button" x-on:click="role = 'buyer'" x-bind:aria-pressed="role === 'buyer'" class="min-h-10 rounded-lg px-4 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">{{ $section['buyer_label'] }}</button>
            <button type="button" x-on:click="role = 'seller'" x-bind:aria-pressed="role === 'seller'" class="min-h-10 rounded-lg px-4 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">{{ $section['seller_label'] }}</button>
        </div>
    </div>

    <div class="mt-8 grid gap-4 lg:grid-cols-2">
        <article class="crypto-reveal rounded-2xl border border-line bg-surface p-5" style="--crypto-reveal-delay: 80ms">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-txt">
                        <span x-text="tradeNumber"></span>
                        <span aria-hidden="true"> · </span>
                        <span x-text="formatNumber(usdt, 2)"></span> USDT
                    </h3>
                    <p class="mt-1 text-xs font-semibold leading-relaxed text-muted">
                        NGN <span x-text="formatNumber(ngn)"></span> at NGN <span x-text="formatNumber(offer?.price ?? 0)"></span> (rate locked)
                        <span aria-hidden="true"> · </span>
                        <span x-text="(role === 'buyer' ? config.seller_prefix : config.buyer_prefix) + ': ' + counterparty"></span>
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-primary-soft px-3 py-1.5 text-[11px] font-bold text-primary-ink" x-text="config.status_labels[stage]"></span>
            </div>

            <ol class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($section['step_labels'] as $index => $stepLabel)
                    <li class="text-[11px] font-bold leading-tight text-muted" x-bind:class="{ 'text-txt': stepDone({{ $index }}), 'text-amber-600 dark:text-amber-400': stepDisputed({{ $index }}) }">
                        <span class="crypto-trade-step-track mb-2 block h-1.5 overflow-hidden rounded-full bg-line">
                            <span class="crypto-trade-step-fill block h-full rounded-full bg-primary" x-bind:class="{ 'is-done': stepDone({{ $index }}), 'is-disputed': stepDisputed({{ $index }}) }"></span>
                        </span>
                        {{ $stepLabel }}
                    </li>
                @endforeach
            </ol>

            <div class="mt-5">
                <div x-show="stage === 0 && role === 'buyer'" class="rounded-2xl border border-line bg-surface-2 p-4">
                    <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ __('Pay to') }}</span><span class="font-extrabold text-txt" x-text="counterparty"></span></div>
                    <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['bank_label'] }}</span><span class="font-extrabold text-txt">{{ $section['sample_bank'] }}</span></div>
                    <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['account_label'] }}</span><span class="font-extrabold text-txt">{{ $section['sample_account'] }}</span></div>
                    <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['reference_label'] }}</span><span class="font-mono font-extrabold text-txt">{{ $section['sample_reference'] }}</span></div>
                    <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['amount_label'] }}</span><span class="font-extrabold text-txt">NGN <span x-text="formatNumber(ngn)"></span></span></div>
                </div>

                <div x-show="stage === 0 && role === 'seller'" x-cloak>
                    <div class="rounded-2xl border border-line bg-surface-2 p-4">
                        <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['buyer_pays_label'] }}</span><span class="font-extrabold text-txt">NGN <span x-text="formatNumber(ngn)"></span></span></div>
                        <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['seller_account_label'] }}</span><span class="font-mono font-extrabold text-txt">{{ $section['sample_account'] }}</span></div>
                        <div class="flex justify-between gap-4 py-1.5 text-xs"><span class="font-semibold text-muted">{{ $section['reference_label'] }}</span><span class="font-mono font-extrabold text-txt">{{ $section['sample_reference'] }}</span></div>
                    </div>
                    <p class="mt-3 text-xs font-semibold text-muted">{{ $section['waiting_payment'] }}</p>
                </div>

                <div x-show="stage === 0 && role === 'buyer'" class="mt-3">
                    <p class="text-xs font-semibold text-muted">{{ $section['payment_window_label'] }}</p>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line"><span class="crypto-payment-window block h-full rounded-full bg-amber-500"></span></div>
                </div>
                <p x-show="stage === 1 && role === 'buyer'" x-cloak class="text-sm font-semibold text-txt">{{ $section['buyer_paid'] }}</p>
                <p x-show="stage === 1 && role === 'seller'" x-cloak class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-xs font-semibold text-txt">{{ $section['check_account'] }}</p>
                <p x-show="stage === 2" x-cloak class="text-sm font-bold text-primary"><span x-text="formatNumber(usdt, 2)"></span> USDT {{ $section['released'] }}</p>
                <p x-show="stage === 3" x-cloak class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-xs font-semibold leading-relaxed text-txt">{{ $section['dispute_open'] }}</p>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <button x-show="stage === 0 && role === 'buyer'" type="button" x-on:click="markPaid()" class="min-h-10 rounded-xl bg-primary px-4 py-2 text-xs font-bold text-primary-foreground transition hover:bg-primary-hover">{{ $section['paid_action'] }}</button>
                <button x-show="stage === 1 && role === 'seller'" x-cloak type="button" x-on:click="releaseCrypto()" class="min-h-10 rounded-xl bg-primary px-4 py-2 text-xs font-bold text-primary-foreground transition hover:bg-primary-hover">{{ $section['release_action'] }}</button>
                <button x-show="stage === 1" x-cloak type="button" x-on:click="openDispute()" class="min-h-10 rounded-xl border border-line bg-surface px-4 py-2 text-xs font-bold text-txt transition hover:border-primary">{{ $section['dispute_action'] }}</button>
                <button x-show="stage >= 2" x-cloak type="button" x-on:click="resetTrade()" class="min-h-10 rounded-xl border border-line bg-surface px-4 py-2 text-xs font-bold text-txt transition hover:border-primary">{{ $section['reset_action'] }}</button>
                <span x-show="(stage === 0 && role === 'seller') || (stage === 1 && role !== 'seller')" x-cloak class="self-center text-xs font-semibold text-muted">{{ $section['no_action'] }}</span>
            </div>
        </article>

        <article class="crypto-reveal overflow-hidden rounded-2xl border border-line bg-surface" style="--crypto-reveal-delay: 160ms">
            <div class="flex items-center gap-3 border-b border-line px-4 py-3">
                <span class="grid size-9 place-items-center rounded-full text-[11px] font-extrabold text-white" x-bind:style="{ backgroundColor: offer?.color ?? '#16a34a' }" x-text="offer?.initials ?? 'KO'" aria-hidden="true"></span>
                <div>
                    <h3 class="text-sm font-extrabold text-txt" x-text="counterparty"></h3>
                    <p class="text-xs font-semibold text-muted">{{ $section['chat_label'] }}</p>
                </div>
            </div>
            <div class="crypto-chat flex h-80 flex-col gap-2 overflow-y-auto p-4" aria-live="polite" aria-label="{{ $section['chat_label'] }}">
                <template x-for="(message, index) in messages" :key="index">
                    <p
                        class="crypto-message max-w-[84%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed"
                        x-bind:class="{
                            'crypto-message-system self-center bg-surface-2 text-center font-semibold text-muted': message.type === 'sys',
                            'self-start rounded-bl-sm bg-surface-2 text-txt': message.type === 'them',
                            'self-end rounded-br-sm bg-primary text-primary-foreground': message.type === 'me',
                        }"
                        x-text="message.text"
                    ></p>
                </template>
            </div>
        </article>
    </div>

    <p class="crypto-reveal mt-4 text-xs leading-relaxed text-muted">{{ $section['demo_disclaimer'] }}</p>
</section>
