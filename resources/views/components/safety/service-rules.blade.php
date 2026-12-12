@props(['section'])

<section id="safety-service-rules" data-source="{{ $section['source'] }}" aria-labelledby="safety-service-rules-title" class="rounded-3xl border border-line bg-surface px-5 py-9 sm:px-8 sm:py-11 lg:px-10">
    <div class="max-w-3xl">
        <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
        <h2 id="safety-service-rules-title" class="mt-3 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $section['title'] }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="mt-7 grid gap-3 sm:grid-cols-2">
        @foreach ($section['items'] as $item)
            <article class="rounded-2xl border border-line bg-surface-2 p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-surface text-primary">
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                    </span>
                    @if (filled($item['badge']))
                        <span class="rounded-full border border-line bg-surface px-3 py-1 text-[11px] font-bold text-muted">{{ $item['badge'] }}</span>
                    @endif
                </div>
                <h3 class="mt-4 text-base font-extrabold text-txt">{{ $item['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="mt-5 flex flex-col gap-4 rounded-2xl border border-warning/30 bg-warning-soft p-5 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-3xl text-sm leading-relaxed text-warning-ink">{{ $section['notice'] }}</p>
        <a href="{{ $section['crypto_cta']['url'] }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-warning/40 bg-surface px-4 py-2.5 text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
            {{ $section['crypto_cta']['label'] }}
            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
        </a>
    </div>
</section>
