@props(['section'])

<section id="safety-hero" data-source="{{ $section['source'] }}" aria-labelledby="safety-hero-title" class="relative overflow-hidden rounded-3xl border border-line bg-surface">
    <div class="pointer-events-none absolute inset-0 text-primary/10 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px]" aria-hidden="true"></div>

    <div class="relative grid items-center gap-10 px-5 py-10 sm:px-10 sm:py-14 lg:grid-cols-[minmax(0,1.08fr)_minmax(18rem,.92fr)] lg:gap-14 lg:px-14 lg:py-16">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-muted">
                <x-lucide-shield-check class="size-3.5 text-primary" aria-hidden="true" />
                {{ $section['eyebrow'] }}
            </span>
            <h1 id="safety-hero-title" class="mt-5 max-w-3xl text-balance text-4xl font-extrabold leading-[1.03] tracking-tight text-txt sm:text-5xl lg:text-6xl">
                {{ $section['title'] }}
            </h1>
            <p class="mt-5 max-w-2xl text-base leading-relaxed text-muted sm:text-lg">
                {{ $section['description'] }}
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="{{ $section['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['primary_cta']['label'] }}
                    <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                </a>
                <a href="{{ $section['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['secondary_cta']['label'] }}
                </a>
            </div>
        </div>

        <aside class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-label="{{ __('Safety checkpoints') }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('A clear path') }}</p>
                    <h2 class="mt-2 text-xl font-extrabold tracking-tight text-txt">{{ __('Every order has a next step.') }}</h2>
                </div>
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                    <x-lucide-shield-check class="size-5" aria-hidden="true" />
                </span>
            </div>

            <ol class="mt-5 space-y-3">
                @foreach ($section['items'] as $item)
                    <li class="flex items-start gap-3 rounded-2xl border border-line bg-surface-2 p-3.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-surface text-primary">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-sm font-extrabold text-txt">{{ $item['title'] }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ $item['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</section>
