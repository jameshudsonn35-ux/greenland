@props(['section', 'offers'])

<section
    id="crypto-hero"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-hero-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 relative overflow-hidden rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14 lg:py-16']) }}
>
    <div class="grid items-center gap-12 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,.95fr)]">
        <div class="crypto-reveal relative z-10">
            @if ($section['eyebrow'] !== '')
                <span class="inline-flex items-center gap-2 rounded-full border border-primary/20 bg-primary-soft px-3 py-1.5 text-xs font-bold text-primary-ink">
                    <span class="size-1.5 rounded-full bg-primary" aria-hidden="true"></span>
                    {{ $section['eyebrow'] }}
                </span>
            @endif

            <h1 id="crypto-hero-title" class="mt-5 max-w-3xl text-4xl font-extrabold leading-[1.03] tracking-[-.035em] text-txt sm:text-5xl lg:text-6xl">
                {{ $section['title'] }}
            </h1>
            <p class="mt-5 max-w-2xl text-base leading-relaxed text-muted sm:text-lg">
                {{ $section['description'] }}
            </p>

            <div class="mt-7 flex flex-wrap gap-3">
                @if ($section['primary_cta'])
                    <a href="{{ $section['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 py-3 text-sm font-bold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ $section['primary_cta']['label'] }}
                    </a>
                @endif
                @if ($section['secondary_cta'])
                    <a href="{{ $section['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line bg-surface px-5 py-3 text-sm font-bold text-txt transition hover:border-primary hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ $section['secondary_cta']['label'] }}
                    </a>
                @endif
            </div>

            <div class="mt-7 flex flex-wrap items-center gap-2">
                @foreach ($section['assets'] as $asset)
                    <span class="inline-flex items-center rounded-full border border-line bg-surface-2 px-3 py-1.5 text-xs font-bold text-muted">{{ $asset }}</span>
                @endforeach
                @if ($section['assets_note'] !== '')
                    <span class="text-xs leading-relaxed text-muted">{{ $section['assets_note'] }}</span>
                @endif
            </div>
        </div>

        <div
            class="crypto-reveal relative mx-auto w-full max-w-[460px]"
            style="--crypto-reveal-delay: 160ms"
            x-data="{
                mode: 'buy',
                amount: {{ $section['default_amount'] }},
                defaultAmount: {{ $section['default_amount'] }},
                sellDefaultAmount: {{ $section['sell_default_amount'] }},
                offers: {
                    buy: @js($offers['buy_offers']),
                    sell: @js($offers['sell_offers']),
                },

                get orderedOffers() {
                    return [...this.offers[this.mode]].sort((left, right) => this.mode === 'buy'
                        ? left.price - right.price
                        : right.price - left.price);
                },

                get bestOffer() {
                    return this.orderedOffers[0] ?? null;
                },

                get receiveAmount() {
                    if (!this.bestOffer || !Number.isFinite(Number(this.amount))) return 0;

                    return this.mode === 'buy'
                        ? Number(this.amount) / this.bestOffer.price
                        : Number(this.amount) * this.bestOffer.price;
                },

                formatNumber(value, decimals = 0) {
                    return Number(value).toLocaleString('en-US', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals,
                    });
                },

                setMode(mode) {
                    this.mode = mode;
                    this.amount = mode === 'buy' ? this.defaultAmount : this.sellDefaultAmount;
                    this.$dispatch('crypto-direction', { mode });
                },

                startTrade() {
                    if (!this.bestOffer) return;
                    this.$dispatch('crypto-start-trade', {
                        offer: this.bestOffer,
                        mode: this.mode,
                        amount: Number(this.amount) || 0,
                    });
                    this.$nextTick(() => document.getElementById('crypto-room')?.scrollIntoView({
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'start',
                    }));
                },
            }"
            x-on:crypto-direction.window="mode = $event.detail.mode; amount = mode === 'buy' ? defaultAmount : sellDefaultAmount"
        >
            <div class="crypto-rings" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="relative rounded-3xl border border-line bg-surface p-5 shadow-[0_30px_60px_-30px_rgba(15,23,42,.35)] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Trade direction') }}">
                        <button type="button" x-on:click="setMode('buy')" x-bind:aria-pressed="mode === 'buy'" class="min-h-9 rounded-lg px-3 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">
                            {{ $section['buy_label'] }}
                        </button>
                        <button type="button" x-on:click="setMode('sell')" x-bind:aria-pressed="mode === 'sell'" class="min-h-9 rounded-lg px-3 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">
                            {{ $section['sell_label'] }}
                        </button>
                    </div>
                    <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted">{{ $section['sample_rates_label'] }}</span>
                </div>

                <label for="crypto-amount" class="mt-4 block rounded-2xl border border-line bg-surface-2 px-4 py-3 transition focus-within:border-primary">
                    <span class="text-xs font-semibold text-muted" x-text="mode === 'buy' ? @js($section['pay_label']) : @js($section['sell_amount_label'])"></span>
                    <span class="mt-1 flex items-center gap-3">
                        <input id="crypto-amount" type="number" min="0" step="any" inputmode="decimal" x-model.number="amount" class="w-full min-w-0 border-0 bg-transparent p-0 text-2xl font-extrabold tracking-tight text-txt outline-none focus:ring-0" autocomplete="off" aria-label="{{ __('Amount to trade') }}">
                        <span class="shrink-0 text-sm font-extrabold text-muted" x-text="mode === 'buy' ? 'NGN' : 'USDT'"></span>
                    </span>
                </label>

                <div class="mt-2 rounded-2xl border border-line bg-surface-2 px-4 py-3">
                    <span class="text-xs font-semibold text-muted">{{ $section['receive_label'] }}</span>
                    <span class="mt-1 flex items-center gap-3">
                        <span class="w-full text-2xl font-extrabold tracking-tight text-txt" x-text="formatNumber(receiveAmount, 2)"></span>
                        <span class="shrink-0 text-sm font-extrabold text-muted" x-text="mode === 'buy' ? 'USDT' : 'NGN'"></span>
                    </span>
                </div>

                <div class="mt-4 space-y-2 text-sm font-semibold">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">{{ $section['best_price_label'] }}</span>
                        <span class="text-right text-txt" x-text="bestOffer ? 'NGN ' + formatNumber(bestOffer.price) + ' per USDT' : '—'"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">{{ $section['reference_rate_label'] }}</span>
                        <span class="text-right text-txt">NGN {{ number_format($section['reference_rate']) }}</span>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="flex justify-between gap-3 text-[11px] font-semibold text-muted">
                        <span>{{ $section['quote_window_label'] }}</span>
                        <span>{{ $section['quote_locked_label'] }}</span>
                    </div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line"><span class="crypto-quote-progress block h-full rounded-full bg-primary"></span></div>
                </div>

                <button type="button" x-on:click="startTrade()" class="mt-5 inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-primary px-4 py-3 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['start_trade_label'] }}
                </button>
            </div>
        </div>
    </div>
</section>
