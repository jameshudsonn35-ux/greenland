<section
    id="gl-features"
    data-source="{{ $section['source'] }}"
    aria-labelledby="gl-features-title"
    class="mt-10 rounded-3xl border border-line bg-surface py-10 shadow-soft sm:mt-14 sm:py-14"
>
    <div class="flex flex-col gap-5 px-5 sm:px-10 lg:flex-row lg:flex-nowrap lg:items-end lg:justify-between lg:px-14">
        <div class="min-w-0 max-w-2xl lg:max-w-xl">
            @if ($section['eyebrow'] !== '')
                <p class="mb-3 text-xs font-extrabold uppercase tracking-[0.16em] text-primary">
                    {{ $section['eyebrow'] }}
                </p>
            @endif

            <h2 id="gl-features-title" class="text-2xl font-extrabold leading-tight tracking-tight text-txt sm:text-3xl lg:text-4xl">
                {{ $section['title'] }}
            </h2>
            @if ($section['description'] !== '')
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                    {{ $section['description'] }}
                </p>
            @endif
        </div>

        @if ($section['cta'])
            <a
                href="{{ $section['cta']['url'] }}"
                class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl border border-primary bg-primary px-4 py-2.5 text-sm font-bold text-primary-foreground hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
            >
                {{ $section['cta']['label'] }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
        @endif
    </div>

    @if ($section['features'] !== [])
        <div id="gl-feature-cards" class="mt-9 grid gap-3 px-5 sm:grid-cols-2 sm:px-10 lg:grid-cols-4 lg:px-14">
            @foreach ($section['features'] as $feature)
                <article class="h-full rounded-2xl border border-line bg-surface p-5 shadow-soft hover:border-primary/35">
                    <div
                        class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-full border border-line"
                        style="background-color: color-mix(in srgb, {{ $feature['tone'] }} 15%, var(--surface)); color: {{ $feature['tone'] }};"
                    >
                        @if ($feature['image'])
                            <img src="{{ $feature['image'] }}" alt="{{ $feature['image_alt'] }}" class="size-full object-cover" loading="lazy" decoding="async">
                        @else
                            <x-dynamic-component :component="'lucide-'.$feature['icon']" class="size-5" aria-hidden="true" />
                        @endif
                    </div>

                    <h3 class="mt-4 text-[15px] font-extrabold leading-snug text-txt">
                        {{ $feature['title'] }}
                    </h3>
                    @if ($feature['text'] !== '')
                        <p class="mt-1.5 text-[13px] leading-relaxed text-muted">
                            {{ $feature['text'] }}
                        </p>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    @if ($section['services'] !== [])
        <div class="mt-9 border-t border-line pt-6">
            <h3 class="px-5 text-xs font-extrabold uppercase tracking-[0.14em] text-muted sm:px-10 lg:px-14">
                {{ __('Services on Greenland') }}
            </h3>

            <div
                id="gl-service-chips"
                role="region"
                aria-label="{{ __('Browse services') }}"
                tabindex="0"
                class="home-service-chip-marquee no-scrollbar max-w-full overflow-hidden px-5 pt-4 focus-visible:outline-none sm:px-10 lg:px-14"
            >
                <div class="home-service-chip-track" style="--service-chip-duration: {{ $section['services_duration'] }}s;">
                    @foreach ([false, true] as $copy)
                        <ul @if ($copy) aria-hidden="true" @endif class="home-service-chip-list flex w-max shrink-0 gap-2.5 pb-2 pr-2.5">
                            @foreach ($section['services'] as $service)
                                <li>
                                    <span class="inline-flex min-h-11 items-center gap-2 rounded-full border border-line bg-surface px-2.5 pr-4 text-sm font-semibold text-txt">
                                        <span
                                            class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full"
                                            style="background-color: color-mix(in srgb, {{ $service['tone'] }} 15%, var(--surface)); color: {{ $service['tone'] }};"
                                        >
                                            @if ($service['image'])
                                                <img src="{{ $service['image'] }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
                                            @else
                                                <x-dynamic-component :component="'lucide-'.$service['icon']" class="size-3.5" aria-hidden="true" />
                                            @endif
                                        </span>
                                        {{ $service['label'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($section['disclaimer'] !== '')
        <p class="mt-5 px-5 text-xs leading-relaxed text-muted sm:px-10 lg:px-14">
            {{ $section['disclaimer'] }}
        </p>
    @endif
</section>