@props(['section'])

<section
    id="business-crypto-preview"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-crypto-title"
    class="rounded-3xl bg-surface-2 px-4 py-10 sm:px-8 sm:py-14 lg:px-12"
    x-data="{
        offers: @js($section['offers']),
        steps: @js($section['steps']),
        totalUsdt: {{ $section['total_usdt'] }},
        currency: @js($section['currency']),
        selected: 0,
        step: 0,
        notified: false,
        reduced: false,
        observer: null,
        timer: null,

        init() {
            this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (this.reduced) {
                this.step = this.steps.length;

                return;
            }

            if ('IntersectionObserver' in window) {
                this.observer = new IntersectionObserver((entries) => {
                    if (!entries[0]?.isIntersecting) return;
                    this.start();
                    this.observer.disconnect();
                    this.observer = null;
                }, { threshold: 0.3 });
                this.observer.observe(this.$refs.tradeCard);

                return;
            }

            this.start();
        },

        destroy() {
            window.clearTimeout(this.timer);
            this.observer?.disconnect();
        },

        get currentOffer() {
            return this.offers[this.selected] ?? this.offers[0];
        },

        formatNumber(value) {
            return Number(value).toLocaleString('en-US');
        },

        get amount() {
            return this.currentOffer.price * this.totalUsdt;
        },

        stepText(index) {
            const step = this.steps[index];

            return step.text
                .replace(':offer', this.currentOffer.name)
                .replace(':amount', this.formatNumber(this.totalUsdt))
                .replace(':currency', this.currency)
                .replace(':total', this.formatNumber(this.amount));
        },

        chooseOffer(index) {
            this.selected = index;
            this.start();
        },

        start() {
            window.clearTimeout(this.timer);
            if (this.reduced) return;
            this.step = 0;
            this.schedule();
        },

        schedule() {
            if (this.step >= this.steps.length) return;

            this.timer = window.setTimeout(() => {
                this.step++;
                this.schedule();
            }, this.steps[this.step].duration_ms);
        },
    }"
>
    <div class="business-reveal flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <span class="inline-flex rounded-full border border-line bg-surface px-3 py-1 text-[11px] font-extrabold text-muted">{{ $section['eyebrow'] }}</span>
            <h2 id="business-crypto-title" class="mt-4 text-balance text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
                {{ $section['title'] }}
            </h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
        </div>

        <div class="flex flex-col items-start gap-2 sm:items-end">
            <button
                type="button"
                x-on:click="notified = true"
                x-bind:disabled="notified"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-default disabled:opacity-70"
            >
                <span x-text="notified ? @js($section['notify_success']) : @js($section['notify_label'])"></span>
                <x-lucide-arrow-right x-show="!notified" class="size-4" aria-hidden="true" />
            </button>
            <span class="sr-only" role="status" x-show="notified" x-cloak>{{ $section['notify_success'] }}</span>
        </div>
    </div>

    <div class="business-reveal mt-7 grid gap-3 sm:grid-cols-3">
        @foreach ($section['stats'] as $stat)
            <div class="rounded-2xl border border-line bg-surface p-4">
                <div class="text-2xl font-extrabold tracking-tight text-txt">{{ $stat['value'] }}</div>
                <div class="mt-1 text-xs font-semibold text-muted">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-2">
        <div class="business-reveal rounded-3xl border border-line bg-surface p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-lg font-extrabold tracking-tight text-txt">{{ __('Buy USDT') }}</h3>
                <span class="rounded-full border border-line bg-surface-2 px-3 py-1 text-[10px] font-extrabold text-muted">{{ $section['offer_label'] }}</span>
            </div>

            <div class="mt-3 space-y-2">
                @foreach ($section['offers'] as $index => $offer)
                    <article class="business-p2p-offer rounded-2xl border border-line bg-surface p-3" x-bind:class="{ 'is-selected': selected === {{ $index }} }">
                        <div class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full text-xs font-extrabold text-white" style="background-color: {{ $offer['color'] }}">{{ $offer['initials'] }}</span>
                            <div class="min-w-0">
                                <h4 class="truncate text-sm font-extrabold text-txt">
                                    {{ $offer['name'] }}
                                    <span class="ml-1 inline-grid size-4 place-items-center rounded-full bg-primary text-white" aria-label="{{ __('Verified trader') }}">
                                        <x-lucide-check class="size-2.5" stroke-width="3" aria-hidden="true" />
                                    </span>
                                </h4>
                                <p class="mt-0.5 text-[11px] font-semibold text-muted">{{ $offer['rating'] }}% · {{ number_format($offer['trades']) }} {{ __('trades') }}</p>
                                <p class="mt-0.5 text-[11px] font-semibold text-muted">{{ $section['currency'] }} {{ number_format($offer['minimum']) }} – {{ $section['currency'] }} {{ number_format($offer['maximum']) }} · {{ $offer['method'] }}</p>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-extrabold text-txt">{{ $section['currency'] }} {{ number_format($offer['price']) }}</div>
                                <div class="text-[10px] font-semibold text-muted">{{ __('per USDT') }}</div>
                                <button
                                    type="button"
                                    x-on:click="chooseOffer({{ $index }})"
                                    x-bind:aria-pressed="selected === {{ $index }}"
                                    class="mt-2 inline-flex min-h-8 items-center rounded-lg bg-primary px-3 py-1.5 text-[11px] font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                >
                                    {{ __('Buy') }}
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div
            x-ref="tradeCard"
            class="business-reveal rounded-3xl border border-line bg-surface p-4 sm:p-5"
            style="--business-reveal-delay: 120ms"
        >
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-lg font-extrabold tracking-tight text-txt">{{ $section['trade_label'] }}</h3>
                <span class="rounded-full border border-line bg-surface-2 px-3 py-1 text-[10px] font-extrabold text-muted" x-text="step >= steps.length ? @js($section['complete_label']) : (step === 0 ? @js($section['ready_label']) : @js($section['progress_label']))"></span>
            </div>

            <ol class="mt-3">
                @foreach ($section['steps'] as $index => $step)
                    <li class="business-trade-step relative grid grid-cols-[32px_minmax(0,1fr)] gap-3 py-2" x-bind:class="{ 'is-done': step > {{ $index }}, 'is-current': step === {{ $index }} }">
                        <span class="business-trade-marker relative z-10 grid size-8 place-items-center rounded-full border-2 border-line bg-surface text-xs font-extrabold text-muted">
                            <span class="business-trade-number">{{ $index + 1 }}</span>
                            <x-lucide-check class="business-trade-check size-3.5" stroke-width="3" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 pt-1">
                            <h4 class="text-sm font-extrabold text-muted">{{ $step['title'] }}</h4>
                            <div class="business-trade-description" x-show="step === {{ $index }}" x-cloak>
                                <p class="mt-1 text-xs leading-relaxed text-muted" x-text="stepText({{ $index }})"></p>
                                @if ($index === 2)
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line">
                                        <span class="business-payment-window block h-full rounded-full bg-primary"></span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="mt-3 rounded-xl bg-surface-2 p-3 text-xs leading-relaxed text-muted">{{ $section['security_note'] }}</p>
        </div>
    </div>

    <p class="mt-4 text-xs leading-relaxed text-muted">{{ $section['disclaimer'] }}</p>
</section>
