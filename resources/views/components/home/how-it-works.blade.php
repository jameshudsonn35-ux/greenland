@php
    $steps = $how['steps'];
    $total = count($steps);

    // Reveal states. Hidden is applied instantly; the transition runs only on the way in.
    $reveal = 'home-how-reveal home-how-transition data-[state=hidden]:translate-y-5 data-[state=hidden]:opacity-0 data-[state=on]:transition-[opacity,translate] data-[state=on]:duration-700 data-[state=on]:ease-[cubic-bezier(.22,1,.36,1)]';
    $stepReveal = 'home-how-transition group-data-[state=hidden]/step:translate-y-[26px] group-data-[state=hidden]/step:opacity-0 group-data-[state=on]/step:transition-[opacity,translate] group-data-[state=on]/step:duration-[600ms] group-data-[state=on]/step:ease-[cubic-bezier(.22,1,.36,1)]';
@endphp

<section
    id="how"
    data-source="{{ $how['source'] }}"
    data-mode="static"
    x-bind:data-mode="mode"
    aria-labelledby="how-title"
    class="scroll-mt-20 rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14"
    x-data="{
        total: {{ $total }},
        mode: 'static',
        reached: {{ $total }},
        progress: 1,
        spineTop: 0,
        spineHeight: 0,
        shown: { head: false, cta: false },
        ticking: false,
        resizer: null,
        revealer: null,
        motionPreference: null,
        motionPreferenceHandler: null,
        motionPreferenceUsesEventListener: true,

        init() {
            this.resizer = new ResizeObserver(() => { this.measure(); this.update(); });
            this.resizer.observe(this.$refs.list);

            this.motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.motionPreferenceHandler = (event) => this.setMotion(event.matches);

            if (this.motionPreference.addEventListener) {
                this.motionPreference.addEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreferenceUsesEventListener = false;
                this.motionPreference.addListener(this.motionPreferenceHandler);
            }

            this.setMotion(this.motionPreference.matches);
        },

        destroy() {
            this.resizer?.disconnect();
            this.revealer?.disconnect();

            if (this.motionPreferenceUsesEventListener) {
                this.motionPreference?.removeEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreference?.removeListener(this.motionPreferenceHandler);
            }
        },

        setMotion(reduced) {
            if (reduced) {
                this.mode = 'static';
                this.reached = this.total;
                this.progress = 1;
                this.revealer?.disconnect();
                this.revealer = null;

                return;
            }

            this.mode = 'animated';
            this.reached = 0;
            this.progress = 0;

            if (! ('IntersectionObserver' in window)) {
                this.shown.head = true;
                this.shown.cta = true;
                this.$nextTick(() => { this.measure(); this.update(); });

                return;
            }

            this.revealer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (! entry.isIntersecting) return;
                    this.shown[entry.target.dataset.reveal] = true;
                    this.revealer.unobserve(entry.target);
                });
            }, { threshold: 0.2 });
            this.$el.querySelectorAll('[data-reveal]').forEach((el) => this.revealer.observe(el));

            this.$nextTick(() => { this.measure(); this.update(); });
        },

        stepState(i) {
            return this.mode !== 'animated' || i < this.reached ? 'on' : 'hidden';
        },

        reveal(key) {
            return this.mode !== 'animated' || this.shown[key] ? 'on' : 'hidden';
        },

        measure() {
            const nodes = this.$refs.list.querySelectorAll('[data-node]');
            if (nodes.length < 2) { this.spineHeight = 0; return; }
            const first = nodes[0];
            const last = nodes[nodes.length - 1];
            this.spineTop = first.offsetTop + first.offsetHeight / 2;
            this.spineHeight = Math.max(0, last.offsetTop - first.offsetTop);
        },

        onScroll() {
            if (this.ticking) return;
            this.ticking = true;
            requestAnimationFrame(() => { this.ticking = false; this.update(); });
        },

        update() {
            if (this.mode !== 'animated') return;

            const nodes = this.$refs.list.querySelectorAll('[data-node]');
            if (! nodes.length) return;

            const line = window.innerHeight * 0.62;
            const centers = Array.from(nodes).map((node) => {
                const rect = node.getBoundingClientRect();
                return rect.top + rect.height / 2;
            });

            const first = centers[0];
            const last = centers[centers.length - 1];
            this.progress = last > first ? Math.min(1, Math.max(0, (line - first) / (last - first))) : 0;

            let r = this.reached;
            while (r < centers.length && centers[r] < line) r++;
            while (r > 0 && centers[r - 1] > line + 90) r--;
            this.reached = r;
        },
    }"
    x-on:scroll.window.passive="onScroll()"
>

    {{-- Heading --}}
    <div
        data-reveal="head"
        data-state="on"
        x-bind:data-state="reveal('head')"
        class="mx-auto max-w-2xl text-center {{ $reveal }}"
    >
        <h2 id="how-title" class="text-balance text-3xl font-extrabold leading-[1.08] tracking-tight sm:text-4xl lg:text-5xl">
            {{ $how['title'] }}
        </h2>
        @if ($how['subtitle'])
            <p class="mx-auto mt-4 max-w-md text-sm leading-relaxed text-muted sm:text-base">{{ $how['subtitle'] }}</p>
        @endif
    </div>

    {{-- Timeline --}}
    <div x-ref="list" class="relative mt-10 lg:mt-14">

        {{-- Spine: positioned from measured node positions; the fill follows scroll --}}
        <span
            aria-hidden="true"
            class="absolute left-[20.5px] w-[3px] rounded-[2px] bg-line lg:left-[calc(50%-1.5px)]"
            style="top: 0; height: 0;"
            x-bind:style="{ top: spineTop + 'px', height: spineHeight + 'px' }"
        >
            <span
                class="absolute inset-0 origin-top rounded-[2px] bg-primary"
                style="transform: scaleY(1);"
                x-bind:style="{ transform: 'scaleY(' + progress + ')' }"
            ></span>
        </span>

        <ol class="m-0 list-none p-0">
            @foreach ($steps as $i => $step)
                @php $flip = $i % 2 === 1; @endphp

                <li
                    data-state="on"
                    x-bind:data-state="stepState({{ $i }})"
                    class="group/step grid grid-cols-[44px_minmax(0,1fr)] gap-x-[1.1rem] py-[1.4rem] lg:grid-cols-[minmax(0,1fr)_44px_minmax(0,1fr)] lg:items-center lg:gap-x-11 lg:py-7"
                >
                    {{-- Node --}}
                    <span
                        data-node
                        aria-hidden="true"
                        class="home-how-node home-how-transition relative z-[1] col-start-1 row-span-2 row-start-1 grid size-11 place-items-center self-start rounded-full border-2 border-line bg-surface font-extrabold text-muted transition-[background-color,color,border-color,scale] duration-[400ms] ease-[cubic-bezier(.2,1.4,.4,1)] group-data-[state=on]/step:scale-110 group-data-[state=on]/step:border-primary group-data-[state=on]/step:bg-primary group-data-[state=on]/step:text-primary-foreground lg:col-start-2 lg:row-span-1 lg:self-center"
                    >{{ $i + 1 }}</span>

                    {{-- Copy --}}
                    <div @class([
                        'col-start-2 row-start-1',
                        $stepReveal,
                        'lg:col-start-1 lg:text-right' => ! $flip,
                        'lg:col-start-3 lg:text-left' => $flip,
                    ])>
                        @if ($step['who'])
                            <span @class([
                                'inline-flex rounded-full px-[0.65rem] py-1 text-[0.7rem] font-bold',
                                'bg-primary-soft text-primary-ink' => $step['highlight'],
                                'bg-surface-2 text-muted' => ! $step['highlight'],
                            ])>{{ $step['who'] }}</span>
                        @endif

                        <h3 class="mt-2.5 text-[length:clamp(1.4rem,2.6vw,1.9rem)] font-extrabold leading-[1.12] tracking-[-0.02em]">
                            {{ $step['title'] }}
                        </h3>

                        @if ($step['text'])
                            <p @class([
                                'mt-2 max-w-[26rem] text-sm leading-normal text-muted',
                                'lg:ms-auto' => ! $flip,
                            ])>{{ $step['text'] }}</p>
                        @endif
                    </div>

                    {{-- Artwork (decorative) --}}
                    @if ($step['art'])
                        <div
                            aria-hidden="true"
                            @class([
                                'col-start-2 row-start-2 mt-4 lg:row-start-1 lg:mt-0',
                                $stepReveal,
                                'group-data-[state=on]/step:delay-[120ms]',
                                'lg:col-start-3' => ! $flip,
                                'lg:col-start-1' => $flip,
                            ])
                        >
                            <div class="grid min-h-[250px] place-items-center rounded-3xl p-5" style="background-color: {{ $step['tone'] }};">
                                <x-dynamic-component :component="'home.how.art.'.$step['art']" />
                            </div>
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Call to action --}}
    @if ($how['cta'])
        <div
            data-reveal="cta"
            data-state="on"
            x-bind:data-state="reveal('cta')"
            class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-primary-deep p-6 text-white sm:p-8 {{ $reveal }}"
        >
            <div>
                <h3 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $how['cta']['title'] }}</h3>
                @if ($how['cta']['text'])
                    <p class="mt-1 text-sm text-white/80">{{ $how['cta']['text'] }}</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-3">
                @if ($how['cta']['primary'])
                    <a href="{{ $how['cta']['primary']['url'] }}"
                       class="home-how-link home-how-transition inline-flex items-center gap-2 rounded-xl border border-white bg-white px-4 py-2.5 text-[0.8125rem] font-semibold text-primary-deep transition hover:bg-white/90">
                        {{ $how['cta']['primary']['label'] }}
                    </a>
                @endif
                @if ($how['cta']['secondary'])
                    <a href="{{ $how['cta']['secondary']['url'] }}"
                       class="home-how-link home-how-transition inline-flex items-center gap-2 rounded-xl border border-white/50 px-4 py-2.5 text-[0.8125rem] font-semibold text-white transition hover:bg-white/10">
                        {{ $how['cta']['secondary']['label'] }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if ($how['disclaimer'])
        <p class="mt-5 text-xs text-muted">{{ $how['disclaimer'] }}</p>
    @endif
</section>