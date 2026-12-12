<section
    id="gl-actions"
    data-source="{{ $section['source'] }}"
    aria-labelledby="gl-actions-title"
    class="home-actions-section mt-10 rounded-3xl border border-line bg-surface px-5 py-10 sm:px-10 sm:py-14 lg:px-14"
    style="--home-actions-duration: {{ $section['interval'] / 1000 }}s;"
    x-data="{
        active: 0,
        total: {{ count($section['actions']) }},
        labels: @js(array_column($section['actions'], 'label')),
        tones: @js(array_column($section['actions'], 'tone')),
        inView: false,
        hovered: false,
        focused: false,
        hidden: document.hidden,
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        visibilityObserver: null,
        revealObserver: null,
        motionPreference: null,
        motionPreferenceHandler: null,
        motionPreferenceUsesEventListener: true,
        visibilityHandler: null,

        get held() {
            return this.hovered || this.focused || ! this.inView || this.hidden;
        },

        get playing() {
            return ! this.reduced && ! this.held && this.total > 1;
        },

        init() {
            this.motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reduced = this.motionPreference.matches;
            this.motionPreferenceHandler = (event) => { this.reduced = event.matches; };

            if (this.motionPreference.addEventListener) {
                this.motionPreference.addEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreferenceUsesEventListener = false;
                this.motionPreference.addListener(this.motionPreferenceHandler);
            }

            this.visibilityHandler = () => { this.hidden = document.hidden; };
            document.addEventListener('visibilitychange', this.visibilityHandler);

            if ('IntersectionObserver' in window) {
                this.visibilityObserver = new IntersectionObserver(([entry]) => {
                    this.inView = entry.isIntersecting;
                }, { threshold: 0.35 });
                this.visibilityObserver.observe(this.$el);

                this.revealObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-revealed');
                            this.revealObserver.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.15 });

                this.$el.classList.add('home-actions-ready');
                this.$el.querySelectorAll('.home-actions-reveal').forEach((element) => {
                    this.revealObserver.observe(element);
                });
            } else {
                this.inView = true;
                this.$el.querySelectorAll('.home-actions-reveal').forEach((element) => {
                    element.classList.add('is-revealed');
                });
            }
        },

        destroy() {
            this.visibilityObserver?.disconnect();
            this.revealObserver?.disconnect();
            document.removeEventListener('visibilitychange', this.visibilityHandler);

            if (this.motionPreferenceUsesEventListener) {
                this.motionPreference?.removeEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreference?.removeListener(this.motionPreferenceHandler);
            }
        },

        select(index) {
            this.active = (index + this.total) % this.total;
        },

        focusActive() {
            this.$nextTick(() => {
                this.$el.querySelectorAll('[data-action-index]')[this.active]?.focus();
            });
        },
    }"
    x-bind:class="{ 'is-playing': playing, 'is-held': held }"
    x-on:pointerenter="if ($event.pointerType === 'mouse') hovered = true"
    x-on:pointerleave="hovered = false"
    x-on:focusin="focused = true"
    x-on:focusout="if (!$el.contains($event.relatedTarget)) focused = false"
    x-on:animationend="if ($event.animationName === 'home-actions-railfill' && playing) $data.select(active + 1)"
>
    <div class="home-actions-reveal home-actions-transitioning" style="--d:0">
        <h2 id="gl-actions-title" class="text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
            {{ $section['title'] }}
        </h2>
        <p class="mt-4 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
            {{ $section['description'] }}
        </p>
    </div>

    <div class="mt-10 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,.95fr)] lg:gap-14">
        <div class="order-first home-actions-reveal home-actions-transitioning lg:order-last lg:sticky lg:top-6" style="--d:2">
            <div
                id="gl-actions-stage"
                role="img"
                aria-label="{{ __('Animated preview of the selected action') }}"
                class="home-actions-stage home-actions-transitioning"
                x-bind:style="{ '--tone': tones[active] }"
            >
                <span id="gl-actions-stage-tag" class="home-actions-stage-tag" x-text="labels[active]">
                    {{ $section['actions'][0]['label'] }}
                </span>

                @foreach ($section['actions'] as $index => $action)
                    <div
                        class="home-actions-scene home-actions-transitioning {{ $loop->first ? 'is-active' : '' }}"
                        data-scene="{{ $action['scene'] }}"
                        x-bind:class="{ 'is-active': active === {{ $index }} }"
                        aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                        x-bind:aria-hidden="active !== {{ $index }}"
                    >
                        @if ($action['scene'] === 'social')
                            <div class="home-actions-scard">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-[34px] shrink-0 place-items-center rounded-full bg-[#16a34a] text-[.8rem] font-extrabold text-white">YB</span>
                                    <div>
                                        <div class="home-actions-t1">{{ '@yourbrand' }}</div>
                                        <div class="home-actions-t2">Instagram · Followers</div>
                                    </div>
                                </div>
                                <div class="home-actions-bars" aria-hidden="true">
                                    <i class="home-actions-animated" style="--i:0;--h:28%"></i><i class="home-actions-animated" style="--i:1;--h:40%"></i><i class="home-actions-animated" style="--i:2;--h:34%"></i><i class="home-actions-animated" style="--i:3;--h:52%"></i>
                                    <i class="home-actions-animated" style="--i:4;--h:48%"></i><i class="home-actions-animated" style="--i:5;--h:66%"></i><i class="home-actions-animated" style="--i:6;--h:78%"></i><i class="home-actions-animated" style="--i:7;--h:94%"></i>
                                </div>
                            </div>
                            <span class="home-actions-bubble home-actions-pop home-actions-animated" style="right:7%;top:17%;--pd:.9s">Starts in 0–30 min</span>
                            <span class="home-actions-bubble home-actions-pop home-actions-animated" style="left:7%;bottom:13%;--pd:1.2s">30-day refill</span>
                        @elseif ($action['scene'] === 'numbers')
                            <div class="home-actions-scard">
                                <div class="home-actions-t2">Temporary number · United Kingdom</div>
                                <div class="mono mt-1 text-[1.35rem] font-extrabold">+44 78•• ••• 310</div>
                                <div class="mt-2 flex items-center gap-2">
                                    <span class="home-actions-dot home-actions-animated"></span>
                                    <span class="home-actions-t2">Waiting for SMS</span>
                                </div>
                            </div>
                            <div class="home-actions-sms home-actions-animated">
                                Your Telegram code is
                                <b class="mono">
                                    <span class="home-actions-digit home-actions-animated" style="--i:0">4</span><span class="home-actions-digit home-actions-animated" style="--i:1">8</span><span class="home-actions-digit home-actions-animated" style="--i:2">2</span><span class="home-actions-digit home-actions-animated" style="--i:3">9</span><span class="home-actions-digit home-actions-animated" style="--i:4">1</span><span class="home-actions-digit home-actions-animated" style="--i:5">3</span>
                                </b>
                            </div>
                        @elseif ($action['scene'] === 'esim')
                            <span class="home-actions-ring home-actions-animated" style="--i:0"></span>
                            <span class="home-actions-ring home-actions-animated" style="--i:1"></span>
                            <span class="home-actions-ring home-actions-animated" style="--i:2"></span>
                            <span class="home-actions-hub">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                    <path d="M5 12.5a10 10 0 0 1 14 0"></path>
                                    <path d="M8 15.5a6 6 0 0 1 8 0"></path>
                                    <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none"></circle>
                                </svg>
                            </span>
                            <span class="home-actions-bubble home-actions-pop home-actions-animated" style="left:8%;top:18%;--pd:.5s">Europe · 5 GB</span>
                            <span class="home-actions-bubble home-actions-pop home-actions-animated" style="right:7%;top:36%;--pd:.8s">Nigeria · 3 GB</span>
                            <span class="home-actions-bubble home-actions-pop home-actions-animated" style="left:20%;bottom:15%;--pd:1.1s">Global · 10 GB</span>
                        @elseif ($action['scene'] === 'gift')
                            <div class="home-actions-gcard home-actions-animated">
                                <div class="flex justify-between">
                                    <span class="home-actions-t1 text-[#3b2406]">Gift card</span>
                                    <span class="home-actions-t2 text-[#7c4a0a]">Digital</span>
                                </div>
                                <div class="text-[2rem] font-extrabold leading-none">$50</div>
                            </div>
                            <div class="home-actions-ok home-actions-animated">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path class="home-actions-animated" d="m5.5 12.5 4.2 4.2 8.8-9"></path>
                                </svg>
                                Code delivered in your order chat
                            </div>
                        @elseif ($action['scene'] === 'websites')
                            <div class="home-actions-scard">
                                <div class="home-actions-t2">Find your domain</div>
                                <div class="home-actions-field">
                                    <span class="home-actions-typed home-actions-animated mono">yourbrand.com</span>
                                    <span class="home-actions-chip-ok home-actions-animated">Available</span>
                                </div>
                                <div class="home-actions-pkg home-actions-animated" style="--pd:2.1s"><span>Starter site</span><span>Ready in 7 days</span></div>
                                <div class="home-actions-pkg home-actions-animated" style="--pd:2.3s"><span>Online store</span><span>Ready in 14 days</span></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-muted">{{ __('Demo preview with sample data.') }}</p>
        </div>

        <div
            id="gl-actions-list"
            role="tablist"
            aria-label="{{ __('What you can do') }}"
            aria-live="polite"
            x-bind:aria-live="playing ? 'off' : 'polite'"
            class="border-t border-line"
        >
            @foreach ($section['actions'] as $index => $action)
                <div
                    class="home-actions-row {{ $loop->first ? 'is-active' : '' }}"
                    x-bind:class="{ 'is-active': active === {{ $index }} }"
                >
                    <button
                        type="button"
                        id="gl-actions-tab-{{ $index }}"
                        data-action-index="{{ $index }}"
                        role="tab"
                        aria-controls="gl-actions-panel-{{ $index }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        tabindex="{{ $loop->first ? '0' : '-1' }}"
                        x-bind:aria-selected="active === {{ $index }}"
                        x-bind:tabindex="active === {{ $index }} ? 0 : -1"
                        class="home-actions-row-btn"
                        x-on:click="$data.select({{ $index }})"
                        x-on:keydown.arrow-down.prevent="$data.select(active + 1); $data.focusActive()"
                        x-on:keydown.arrow-up.prevent="$data.select(active - 1); $data.focusActive()"
                    >
                        <span class="home-actions-row-title home-actions-transitioning">{{ $action['title'] }}</span>
                        <span class="home-actions-row-meta">{{ $action['meta'] }}</span>
                    </button>
                    <div
                        id="gl-actions-panel-{{ $index }}"
                        role="tabpanel"
                        aria-labelledby="gl-actions-tab-{{ $index }}"
                        aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                        x-bind:aria-hidden="active !== {{ $index }}"
                        x-bind:inert="active !== {{ $index }}"
                        class="home-actions-row-detail home-actions-transitioning"
                        x-bind:class="{ 'is-active': active === {{ $index }} }"
                    >
                        <div class="home-actions-row-clip">
                            <div class="home-actions-row-inner home-actions-transitioning">
                                <p class="text-sm leading-relaxed text-muted sm:text-[15px]">{{ $action['text'] }}</p>
                                @if ($action['cta'])
                                    <a class="home-actions-cta home-actions-transitioning" href="{{ $action['cta']['url'] }}">
                                        {{ $action['cta']['label'] }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
