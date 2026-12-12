<section
    id="gl-services"
    data-source="{{ $section['source'] }}"
    aria-labelledby="gl-services-title"
    class="home-services-section mt-10 rounded-3xl bg-surface-2 px-4 py-10 sm:px-8 sm:py-14 lg:px-12"
    x-data="{
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        visibilityObserver: null,
        motionPreference: null,
        motionPreferenceHandler: null,
        motionPreferenceUsesEventListener: true,
        delayedRuns: [],

        init() {
            this.motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reduced = this.motionPreference.matches;
            this.motionPreferenceHandler = (event) => {
                this.reduced = event.matches;
                if (this.reduced) this.stopAnimations();
            };

            if (this.motionPreference.addEventListener) {
                this.motionPreference.addEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreferenceUsesEventListener = false;
                this.motionPreference.addListener(this.motionPreferenceHandler);
            }

            if ('IntersectionObserver' in window) {
                this.visibilityObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;

                        entry.target.classList.add('is-revealed');
                        this.visibilityObserver.unobserve(entry.target);
                        const tile = entry.target.querySelector('.home-services-tile');

                        if (tile) window.setTimeout(() => this.runTile(tile), 500);
                    });
                }, { threshold: 0.25 });

                this.$el.classList.add('home-services-ready');
                this.$el.querySelectorAll('.home-services-reveal').forEach((element) => {
                    this.visibilityObserver.observe(element);
                });
            } else {
                this.$el.querySelectorAll('.home-services-reveal').forEach((element) => {
                    element.classList.add('is-revealed');
                    const tile = element.querySelector('.home-services-tile');

                    if (tile) this.runTile(tile);
                });
            }
        },

        destroy() {
            this.visibilityObserver?.disconnect();
            this.stopAnimations();

            if (this.motionPreferenceUsesEventListener) {
                this.motionPreference?.removeEventListener('change', this.motionPreferenceHandler);
            } else {
                this.motionPreference?.removeListener(this.motionPreferenceHandler);
            }
        },

        runTile(tile) {
            if (this.reduced || !tile) return;

            window.clearTimeout(tile.homeServicesTimer);
            tile.classList.remove('is-running');
            void tile.offsetWidth;
            tile.classList.add('is-running');
            tile.homeServicesTimer = window.setTimeout(() => tile.classList.remove('is-running'), 7800);
        },

        playAll() {
            this.delayedRuns.forEach((timer) => window.clearTimeout(timer));
            this.delayedRuns = [];

            this.$el.querySelectorAll('.home-services-tile').forEach((tile, index) => {
                this.delayedRuns.push(window.setTimeout(() => this.runTile(tile), index * 260));
            });
        },

        stopAnimations() {
            this.delayedRuns.forEach((timer) => window.clearTimeout(timer));
            this.delayedRuns = [];

            this.$el.querySelectorAll('.home-services-tile').forEach((tile) => {
                window.clearTimeout(tile.homeServicesTimer);
                tile.classList.remove('is-running');
            });
        },
    }"
>
    <div class="home-services-reveal home-services-transitioning mb-9 flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <h2 id="gl-services-title" class="text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
                {{ $section['title'] }}
            </h2>
            @if ($section['description'] !== '')
                <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">
                    {{ $section['description'] }}
                </p>
            @endif
        </div>

        @if ($section['play_all_label'] !== '')
            <button
                id="gl-services-play-all"
                type="button"
                aria-label="{{ __('Play all service flows') }}"
                x-on:click="playAll()"
                class="home-services-play-all home-services-transitioning inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-txt hover:border-primary hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
            >
                <x-lucide-play class="size-3.5" aria-hidden="true" />
                {{ $section['play_all_label'] }}
            </button>
        @endif
    </div>

    <div id="gl-services-bento" class="home-services-bento">
        @foreach ($section['services'] as $index => $service)
            <div class="home-services-reveal home-services-transitioning {{ $service['wide'] ? 'home-services-span-2' : '' }}" style="--d:{{ $index }}">
                <article
                    class="home-services-tile home-services-transitioning {{ $service['filled'] ? 'is-filled' : '' }}"
                    style="--tone: {{ $service['tone'] }}"
                >
                    <div class="home-services-head">
                        <span class="home-services-head-icon">
                            <x-dynamic-component :component="'lucide-'.$service['icon']" class="size-[22px]" aria-hidden="true" />
                        </span>
                        <h3 class="home-services-title">{{ $service['name'] }}</h3>
                        @if ($service['price'] !== '')
                            <span class="home-services-price">{{ $service['price'] }}</span>
                        @endif
                    </div>

                    @if ($service['description'] !== '')
                        <p class="home-services-description">{{ $service['description'] }}</p>
                    @endif

                    <div class="home-services-flow" role="group" aria-label="{{ __('How it works') }}: {{ implode(', then ', array_column($service['flow'], 'label')) }}">
                        <span class="home-services-track" aria-hidden="true">
                            <span class="home-services-dot home-services-animated"></span>
                        </span>
                        <ol class="home-services-steps">
                            @foreach ($service['flow'] as $stepIndex => $step)
                                <li class="home-services-step" style="--k:{{ $stepIndex }}">
                                    <span class="home-services-step-icon home-services-animated">
                                        <x-dynamic-component :component="'lucide-'.$step['icon']" class="size-[18px]" aria-hidden="true" />
                                    </span>
                                    <span>{{ $step['label'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @if ($service['note'] !== '')
                        <p class="home-services-note">{{ $service['note'] }}</p>
                    @endif

                    <div class="home-services-foot">
                        @if ($service['speed'] !== '')
                            <span class="home-services-chip">
                                <x-lucide-clock class="size-3" aria-hidden="true" />
                                {{ $service['speed'] }}
                            </span>
                        @endif
                        <a
                            class="home-services-more"
                            href="{{ $service['url'] }}"
                            aria-label="{{ __('See options for :service', ['service' => $service['name']]) }}"
                        >
                            {{ __('See options') }}
                            <x-lucide-chevron-right class="size-3.5 transition-transform" aria-hidden="true" />
                        </a>
                    </div>
                </article>
            </div>
        @endforeach
    </div>

    @if ($section['disclaimer'] !== '')
        <p class="mt-6 text-xs leading-relaxed text-muted">{{ $section['disclaimer'] }}</p>
    @endif
</section>
