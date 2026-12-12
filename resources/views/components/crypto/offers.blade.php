@props(['section'])

<section
    id="crypto-offers"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-offers-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14']) }}
    x-data="{
        mode: 'buy',
        method: 'all',
        methods: @js($section['methods']),
        buyDefaultAmount: {{ $section['buy_default_amount'] }},
        sellDefaultAmount: {{ $section['sell_default_amount'] }},
        buyOffers: @js($section['buy_offers']),
        sellOffers: @js($section['sell_offers']),

        get visibleOffers() {
            const offers = this.mode === 'buy' ? this.buyOffers : this.sellOffers;
            const filtered = this.method === 'all'
                ? [...offers]
                : offers.filter((offer) => offer.methods.includes(this.method));

            return filtered.sort((left, right) => this.mode === 'buy'
                ? left.price - right.price
                : right.price - left.price);
        },

        setMode(mode) {
            this.mode = mode;
            this.$dispatch('crypto-direction', { mode });
        },

        formatNumber(value) {
            return Number(value).toLocaleString('en-US');
        },

        startTrade(offer) {
            this.$dispatch('crypto-start-trade', {
                offer,
                mode: this.mode,
                amount: this.mode === 'buy' ? this.buyDefaultAmount : this.sellDefaultAmount,
            });
            this.$nextTick(() => document.getElementById('crypto-room')?.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                block: 'start',
            }));
        },
    }"
    x-on:crypto-direction.window="mode = $event.detail.mode"
>
    <div class="crypto-reveal flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <h2 id="crypto-offers-title" class="text-3xl font-extrabold leading-[1.06] tracking-tight text-txt sm:text-4xl lg:text-5xl">{{ $section['title'] }}</h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
        </div>

        <div class="inline-flex rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Trade direction') }}">
            <button type="button" x-on:click="setMode('buy')" x-bind:aria-pressed="mode === 'buy'" class="min-h-10 rounded-lg px-4 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">{{ __('Buy USDT') }}</button>
            <button type="button" x-on:click="setMode('sell')" x-bind:aria-pressed="mode === 'sell'" class="min-h-10 rounded-lg px-4 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground">{{ __('Sell USDT') }}</button>
        </div>
    </div>

    <div class="crypto-reveal mt-6 flex flex-wrap items-center gap-2" role="group" aria-label="{{ $section['method_filter_label'] }}">
        <button
            type="button"
            x-on:click="method = 'all'"
            x-bind:aria-pressed="method === 'all'"
            class="rounded-full border border-line bg-surface px-3 py-2 text-xs font-bold text-muted transition aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary"
        >{{ $section['all_methods_label'] }}</button>
        @foreach ($section['methods'] as $paymentMethod)
            <button
                type="button"
                x-on:click="method = @js($paymentMethod)"
                x-bind:aria-pressed="method === @js($paymentMethod)"
                class="rounded-full border border-line bg-surface px-3 py-2 text-xs font-bold text-muted transition aria-pressed:border-primary aria-pressed:bg-primary-soft aria-pressed:text-primary"
            >{{ $paymentMethod }}</button>
        @endforeach
    </div>

    <div class="mt-3 space-y-3">
        <template x-for="(offer, index) in visibleOffers" :key="offer.name">
            <article class="crypto-offer-card grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:gap-4" x-bind:style="{ '--crypto-offer-index': index }">
                <span class="grid size-11 shrink-0 place-items-center rounded-full text-xs font-extrabold text-white" x-bind:style="{ backgroundColor: offer.color }" x-text="offer.initials" aria-hidden="true"></span>
                <div class="min-w-0">
                    <h3 class="flex items-center gap-1 text-sm font-extrabold text-txt">
                        <span class="truncate" x-text="offer.name"></span>
                        <span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary text-white" aria-label="{{ __('Verified trader') }}">
                            <x-lucide-check class="size-2.5" aria-hidden="true" />
                        </span>
                    </h3>
                    <p class="mt-0.5 text-xs font-semibold text-muted">
                        <span x-text="offer.rating + '%'"></span>
                        <span aria-hidden="true"> · </span>
                        <span x-text="offer.trades"></span>
                        {{ __('trades · replies in ~') }}<span x-text="offer.reply_minutes"></span> {{ __('min') }}
                    </p>
                    <p class="mt-0.5 text-xs font-semibold text-muted">
                        NGN <span x-text="formatNumber(offer.minimum)"></span> – NGN <span x-text="formatNumber(offer.maximum)"></span>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <template x-for="paymentMethod in offer.methods" :key="paymentMethod">
                            <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold text-muted" x-text="paymentMethod"></span>
                        </template>
                    </div>
                </div>
                <div class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:block sm:text-right">
                    <div>
                        <p class="text-lg font-extrabold text-txt">NGN <span x-text="formatNumber(offer.price)"></span></p>
                        <p class="text-xs font-semibold text-muted">{{ __('per USDT') }}</p>
                    </div>
                    <button
                        type="button"
                        x-on:click="startTrade(offer)"
                        class="inline-flex min-h-9 items-center justify-center rounded-lg bg-primary px-3 py-2 text-xs font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:mt-2"
                    >
                        <span x-text="mode === 'buy' ? @js(__('Buy USDT')) : @js(__('Sell USDT'))"></span>
                    </button>
                </div>
            </article>
        </template>
        <p x-show="visibleOffers.length === 0" x-cloak class="py-8 text-center text-sm font-semibold text-muted">{{ $section['empty_message'] }}</p>
    </div>

    @if ($section['disclaimer'] !== '')
        <p class="mt-4 text-xs leading-relaxed text-muted">{{ $section['disclaimer'] }}</p>
    @endif
</section>
