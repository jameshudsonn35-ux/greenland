@props(['section'])

<section id="services-page-faq" data-source="{{ $section['source'] }}" aria-labelledby="services-page-faq-title" class="rounded-3xl border border-line bg-surface px-5 py-9 sm:px-8 sm:py-11 lg:px-10">
    <div class="max-w-3xl">
        <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
        <h2 id="services-page-faq-title" class="mt-3 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $section['title'] }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="mt-7 divide-y divide-line border-y border-line">
        @foreach ($section['items'] as $item)
            <details class="group py-4">
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 text-left text-sm font-extrabold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:text-base">
                    {{ $item['title'] }}
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-surface-2 text-muted" aria-hidden="true">
                        <x-lucide-plus class="size-4" />
                    </span>
                </summary>
                <p class="max-w-4xl pb-2 pr-10 pt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
            </details>
        @endforeach
    </div>
</section>
