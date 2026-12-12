@php
    $slides = $hero['slides'];
    $total = count($slides);
    $fade = 'transition-[opacity,visibility] duration-500 motion-reduce:transition-none';
@endphp

<section
    id="gl-hero"
    data-source="{{ $hero['source'] }}"
    aria-roledescription="carousel"
    aria-label="{{ $hero['label'] }}"
    class="relative isolate overflow-hidden rounded-3xl bg-green-950 text-white [&_:focus-visible]:outline-white"
    x-data="{
        active: 0,
        total: {{ $total }},
        interval: {{ (int) $hero['interval'] }},
        autoplay: {{ $hero['autoplay'] ? 'true' : 'false' }},
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        hovered: false,
        focused: false,
        inView: true,
        timer: null,
        observer: null,

        get running() {
            return this.timer !== null && ! this.hovered && ! this.focused && this.inView;
        },

        init() {
            this.observer = new IntersectionObserver(([entry]) => { this.inView = entry.isIntersecting; });
            this.observer.observe(this.$el);
            this.start();
        },
        destroy() {
            this.stop();
            this.observer?.disconnect();
        },

        start() {
            if (! this.autoplay || this.reduced || this.total < 2) return;
            this.stop();
            this.timer = setInterval(() => this.tick(), this.interval);
        },
        stop() { clearInterval(this.timer); this.timer = null; },
        restart() { this.stop(); this.start(); },
        tick() {
            if (! this.$el.isConnected) return this.stop();
            if (this.hovered || this.focused || ! this.inView || document.hidden) return;
            this.active = (this.active + 1) % this.total;
        },
    }"
    x-on:pointerenter="hovered = $event.pointerType === 'mouse'"
    x-on:pointerleave="hovered = false"
    x-on:focusin="focused = $event.target.matches(':focus-visible')"
    x-on:focusout="focused = false"
>

    {{-- ───────── Backgrounds (one per slide, cross-fading) ───────── --}}
    <div class="absolute inset-0 -z-10" aria-hidden="true">
        @foreach ($slides as $i => $slide)
            <div
                class="absolute inset-0 {{ $fade }} {{ $loop->first ? 'opacity-100 visible' : 'opacity-0 invisible' }}"
                x-bind:class="{ 'opacity-100 visible': active === {{ $i }}, 'opacity-0 invisible': active !== {{ $i }} }"
                style="background-image: linear-gradient(135deg, {{ $slide['from'] }}, {{ $slide['to'] }});"
            >
                @if ($slide['image'])
                    <img
                        src="{{ $slide['image'] }}"
                        alt=""
                        class="absolute inset-0 size-full object-cover"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        decoding="async"
                    >
                @else
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_75%_30%,rgb(255_255_255/0.14),transparent_60%)]"></div>
                    <svg class="absolute inset-0 size-full text-white" viewBox="0 0 1200 700" preserveAspectRatio="xMaxYMid slice"
                         fill="none" stroke="currentColor" stroke-opacity="0.12">
                        <circle cx="900" cy="220" r="120" />
                        <circle cx="900" cy="220" r="220" />
                        <circle cx="900" cy="220" r="320" />
                        <circle cx="900" cy="220" r="420" />
                        <circle cx="900" cy="220" r="520" />
                    </svg>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Readability scrim: always on, so white text is never at the mercy of an image --}}
    <div class="absolute inset-0 -z-10 bg-linear-to-b from-neutral-950/70 via-neutral-950/55 to-neutral-950/70 lg:bg-linear-to-r lg:from-neutral-950/80 lg:via-neutral-950/50 lg:to-neutral-950/20" aria-hidden="true"></div>

    <div class="grid items-center gap-10 px-5 py-10 sm:px-10 sm:py-14 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:px-14 lg:py-16">

        {{-- ───────── Left: slide copy ───────── --}}
        <div class="min-w-0">

            {{-- Stacked slides: only the active one is visible, focusable and announced --}}
            <div class="grid" x-bind:aria-live="running ? 'off' : 'polite'">
                @foreach ($slides as $i => $slide)
                    @php $heading = $loop->first ? 'h1' : 'h2'; @endphp

                    <div
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ __(':current of :total', ['current' => $i + 1, 'total' => $total]) }}"
                        x-bind:aria-hidden="active !== {{ $i }}"
                        class="col-start-1 row-start-1 {{ $fade }} {{ $loop->first ? 'opacity-100 visible' : 'opacity-0 invisible' }}"
                        x-bind:class="{ 'opacity-100 visible': active === {{ $i }}, 'opacity-0 invisible': active !== {{ $i }} }"
                    >
                        <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-2.5 py-1 text-[11px] font-semibold">
                            {{ $slide['badge'] }}
                        </span>

                        <{{ $heading }} class="mt-4 max-w-xl text-balance text-3xl font-extrabold leading-[1.1] tracking-tight sm:text-4xl lg:text-5xl">
                            {{ $slide['title'] }}
                        </{{ $heading }}>

                        @if ($slide['description'])
                            <p class="mt-4 max-w-lg text-sm leading-relaxed text-white/80 sm:text-base">
                                {{ $slide['description'] }}
                            </p>
                        @endif

                        @if ($slide['cta'] || $slide['cta2'])
                            <div class="mt-6 flex flex-wrap gap-3">
                                @if ($slide['cta'])
                                    <a href="{{ $slide['cta']['url'] }}"
                                       class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:bg-primary-hover">
                                        {{ $slide['cta']['label'] }}
                                    </a>
                                @endif
                                @if ($slide['cta2'])
                                    <a href="{{ $slide['cta2']['url'] }}"
                                       class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-white/30 bg-white/12 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                                        {{ $slide['cta2']['label'] }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

        </div>

        {{-- ───────── Right: static phone with the selected service ───────── --}}
        <div class="flex flex-col items-center justify-self-center max-sm:-mb-14 max-sm:origin-top max-sm:scale-90">
            <div
                role="img"
                aria-label="{{ __('Phone preview of the app showing the selected service') }}"
                class="relative h-[548px] w-[272px] rounded-[2.6rem] bg-[#0b1220] p-[9px] shadow-[inset_0_0_0_2px_#243049,0_30px_60px_-20px_rgb(0_0_0/0.55)]"
            >
                <span class="absolute left-1/2 top-2 z-10 h-[22px] w-[84px] -translate-x-1/2 rounded-full bg-[#0b1220]"></span>

                <div class="grid size-full overflow-hidden rounded-[2.1rem] bg-surface text-txt">
                    @foreach ($slides as $i => $slide)
                        @php $screen = $slide['screen']; @endphp

                        <div
                            aria-hidden="true"
                            class="col-start-1 row-start-1 flex h-full flex-col transition-[opacity,visibility] duration-300 motion-reduce:transition-none {{ $loop->first ? 'opacity-100 visible' : 'opacity-0 invisible' }}"
                            x-bind:class="{ 'opacity-100 visible': active === {{ $i }}, 'opacity-0 invisible': active !== {{ $i }} }"
                        >
                            <div class="flex items-center justify-between px-5 pt-3 text-[10px] font-bold">
                                <span>9:41</span>
                                <span class="text-muted">{{ __('Demo') }}</span>
                            </div>

                            <div class="mt-5 flex items-center gap-2 px-4">
                                <span class="grid size-7 place-items-center rounded-lg bg-brand text-white">
                                    <flux:icon.sparkles class="size-4" />
                                </span>
                                <div>
                                    <div class="text-[10px] text-muted">{{ config('app.name', 'Greenland') }}</div>
                                    <div class="text-xs font-extrabold leading-none">{{ $screen['app'] }}</div>
                                </div>
                            </div>

                            @if ($screen['head'])
                                <div class="mt-4 px-4 text-sm font-extrabold">{{ $screen['head'] }}</div>
                            @endif

                            @if ($screen['chips'])
                                <div class="mt-2 flex flex-wrap gap-1.5 px-4">
                                    @foreach ($screen['chips'] as $chip)
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                            'bg-primary text-primary-foreground' => $loop->first,
                                            'bg-surface-2 text-muted' => ! $loop->first,
                                        ])>{{ $chip }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-3 flex flex-1 flex-col gap-2 px-4">
                                @foreach ($screen['rows'] as $row)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-line bg-surface-2 p-2.5">
                                        <div class="min-w-0">
                                            <div class="truncate text-[11px] font-bold">{{ $row['title'] }}</div>
                                            <div class="truncate text-[9.5px] text-muted">{{ $row['meta'] }}</div>
                                        </div>
                                        <div class="shrink-0 text-[11px] font-extrabold">{{ $row['price'] }}</div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="px-4 pb-3 pt-3">
                                @if ($screen['cta'])
                                    <div class="rounded-xl bg-primary py-2.5 text-center text-xs font-bold text-primary-foreground">{{ $screen['cta'] }}</div>
                                @endif
                                <div class="mt-3 flex justify-center gap-4">
                                    @foreach ([0, 1, 2, 3] as $dot)
                                        <span @class(['size-1.5 rounded-full', 'bg-primary' => $dot === 0, 'bg-line' => $dot !== 0])></span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>