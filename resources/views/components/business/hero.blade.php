@props(['section'])

<section
    id="business-hero"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-hero-title"
    class="relative overflow-hidden rounded-3xl border border-line bg-surface"
>
    <div class="business-dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>

    <div class="relative grid items-center gap-10 px-5 py-10 sm:px-10 sm:py-14 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,.95fr)] lg:gap-14 lg:px-14 lg:py-16">
        <div class="business-reveal relative z-10">
            <span class="inline-flex items-center rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-muted">
                {{ $section['eyebrow'] }}
            </span>
            <h1 id="business-hero-title" class="mt-5 max-w-3xl text-balance text-4xl font-extrabold leading-[1.03] tracking-tight text-txt sm:text-5xl lg:text-6xl">
                {{ $section['title'] }}
            </h1>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-muted">
                {{ $section['description'] }}
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="{{ $section['primary_cta']['url'] }}" class="group inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['primary_cta']['label'] }}
                    <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                </a>
                <a href="{{ $section['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-bold text-txt transition hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['secondary_cta']['label'] }}
                    <span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-muted">{{ $section['secondary_badge'] }}</span>
                </a>
            </div>

            <ul class="mt-7 flex list-none flex-wrap gap-x-6 gap-y-2 p-0">
                @foreach ($section['claims'] as $claim)
                    <li class="inline-flex items-center gap-2 text-sm font-semibold text-txt">
                        <span class="grid size-5 place-items-center rounded-full bg-primary-soft text-primary">
                            <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                        </span>
                        {{ $claim }}
                    </li>
                @endforeach
            </ul>
        </div>

        <div
            class="business-reveal relative mx-auto w-full max-w-[440px] pb-6 pt-5"
            style="--business-reveal-delay: 120ms"
            x-data="{
                orders: @js($section['demo_orders']),
                states: @js($section['order_states']),
                events: @js($section['order_events']),
                colors: @js($section['order_colors']),
                feeRate: {{ $section['fee_rate_percent'] }},
                step: 0,
                orderIndex: 0,
                orderNumber: 1042,
                availableCents: {{ $section['starting_balance_cents'] }},
                heldCents: {{ $section['starting_hold_cents'] }},
                reduced: false,
                timer: null,
                observer: null,

                init() {
                    this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    if (this.reduced) {
                        this.step = 3;
                        this.availableCents += this.net(this.currentOrder.amount_cents);

                        return;
                    }

                    if ('IntersectionObserver' in window) {
                        this.observer = new IntersectionObserver((entries) => {
                            if (!entries[0]?.isIntersecting) return;
                            this.start();
                            this.observer.disconnect();
                            this.observer = null;
                        }, { threshold: 0.25 });
                        this.observer.observe(this.$el);

                        return;
                    }

                    this.start();
                },

                destroy() {
                    window.clearTimeout(this.timer);
                    this.observer?.disconnect();
                },

                get currentOrder() {
                    return this.orders[this.orderIndex] ?? this.orders[0];
                },

                get currentEvent() {
                    return this.events[this.step] ?? '';
                },

                get currentColor() {
                    return this.colors[this.step] ?? '#16a34a';
                },

                formatCents(value) {
                    return '$' + (Number(value) / 100).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });
                },

                net(amount) {
                    return Math.round(Number(amount) * (100 - this.feeRate) / 100);
                },

                start() {
                    if (this.timer || this.reduced) return;
                    this.schedule();
                },

                schedule() {
                    const delays = [1400, 1400, 1400, 1800];
                    this.timer = window.setTimeout(() => {
                        this.timer = null;
                        this.advance();
                        this.schedule();
                    }, delays[this.step] ?? 1400);
                },

                advance() {
                    if (this.step === 3) {
                        this.orderIndex = (this.orderIndex + 1) % this.orders.length;
                        this.orderNumber++;
                        this.step = 0;

                        return;
                    }

                    this.step++;

                    if (this.step === 1) this.heldCents += this.currentOrder.amount_cents;
                    if (this.step === 3) {
                        this.heldCents = Math.max(0, this.heldCents - this.currentOrder.amount_cents);
                        this.availableCents += this.net(this.currentOrder.amount_cents);
                    }
                },
            }"
        >
            <div class="business-order-card rounded-[1.6rem] border border-line bg-surface p-5" role="group" aria-label="{{ __('Animated sample order lifecycle') }}">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-sm font-extrabold text-txt">
                        <span class="business-live-dot size-2.5 rounded-full bg-primary" aria-hidden="true"></span>
                        {{ __('Your store') }}
                    </span>
                    <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-muted">{{ __('Demo') }}</span>
                </div>

                <div class="mt-4 flex items-center gap-3 rounded-2xl border border-line bg-surface-2 p-3">
                    <span class="business-order-icon grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary" x-bind:style="{ '--business-order-tone': currentOrder.color }">
                        @foreach ($section['demo_orders'] as $index => $order)
                            <span x-show="orderIndex === {{ $index }}" x-cloak>
                                <x-dynamic-component :component="'lucide-'.$order['icon']" class="size-5" aria-hidden="true" />
                            </span>
                        @endforeach
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-extrabold text-txt" x-text="currentOrder.item"></p>
                        <p class="mt-0.5 truncate text-xs font-semibold text-muted">
                            {{ __('Order') }} #GL-<span x-text="orderNumber"></span>
                            <span aria-hidden="true"> · </span>
                            <span x-text="formatCents(currentOrder.amount_cents)"></span>
                        </p>
                    </div>
                    <span class="business-order-status shrink-0 rounded-full border border-line bg-surface px-2.5 py-1 text-[10px] font-extrabold text-txt" x-bind:style="{ '--business-state-color': currentColor }" x-text="states[step]"></span>
                </div>

                <ol class="mt-5 grid grid-cols-4 gap-1.5" aria-label="{{ __('Order progress') }}">
                    @foreach ($section['order_states'] as $index => $state)
                        <li class="business-order-segment min-w-0" x-bind:class="{ 'is-done': step >= 1 && {{ $index }} <= step }">
                            <span class="block h-1.5 overflow-hidden rounded-full bg-line"></span>
                            <span class="mt-1.5 block truncate text-[10px] font-bold text-muted">{{ $state }}</span>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <div class="rounded-2xl border border-line bg-surface-2 p-3">
                        <span class="text-[11px] font-semibold text-muted">{{ __('Available') }}</span>
                        <b class="mt-1 block text-xl font-extrabold tracking-tight text-txt" x-text="formatCents(availableCents)"></b>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface-2 p-3">
                        <span class="text-[11px] font-semibold text-muted">{{ __('On hold') }}</span>
                        <b class="mt-1 block text-xl font-extrabold tracking-tight text-txt" x-text="formatCents(heldCents)"></b>
                    </div>
                </div>

                <div class="pointer-events-none absolute -bottom-1 left-0 right-0 flex justify-between gap-2 px-1">
                    <span class="business-order-toast max-w-[78%] items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-2 text-[10px] font-extrabold text-txt shadow-lg" x-bind:class="{ 'is-shown': step >= 1 }" aria-live="off">
                        <span class="grid size-4 shrink-0 place-items-center rounded-full bg-primary text-white">
                            <x-lucide-check class="size-2.5" stroke-width="3" aria-hidden="true" />
                        </span>
                        <span class="truncate">{{ __('Webhook sent') }} · <span class="font-mono" x-text="currentEvent"></span> · 200</span>
                    </span>
                    <span class="business-order-toast rounded-full border border-line bg-surface px-3 py-2 text-[10px] font-extrabold text-primary shadow-lg" x-bind:class="{ 'is-shown': step === 3 }" x-text="'+' + formatCents(net(currentOrder.amount_cents))"></span>
                </div>
            </div>

            <div class="mt-6 flex justify-between gap-3">
                <p class="max-w-xs text-[11px] leading-relaxed text-muted">{{ $section['demo_note'] }}</p>
            </div>
        </div>
    </div>

    <div class="relative flex flex-wrap items-center gap-3 border-t border-line px-5 py-5 sm:px-10 lg:px-14">
        <span class="text-sm font-semibold text-txt">{{ $section['currency_label'] }}</span>
        @foreach ($section['currencies'] as $currency)
            <span class="rounded-full border border-line bg-surface px-3 py-1 text-xs font-bold text-muted">{{ $currency }}</span>
        @endforeach
    </div>
</section>
