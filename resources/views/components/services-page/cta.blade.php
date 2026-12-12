@props(['section'])

<section id="services-page-cta" data-source="{{ $section['source'] }}" aria-labelledby="services-page-cta-title" class="relative overflow-hidden rounded-3xl border border-primary/20 bg-primary-soft px-5 py-8 sm:px-8 sm:py-10 lg:px-10">
    <div class="pointer-events-none absolute -right-10 -top-20 size-64 rounded-full border border-primary/10" aria-hidden="true"></div>
    <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-3xl">
            <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
            <h2 id="services-page-cta-title" class="mt-3 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ $section['title'] }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-3">
            <a href="{{ $section['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                {{ $section['primary_cta']['label'] }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
            <a href="{{ $section['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl border border-primary/20 bg-surface px-4 py-3 text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                {{ $section['secondary_cta']['label'] }}
            </a>
        </div>
    </div>
</section>
