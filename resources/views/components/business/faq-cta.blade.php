@props(['section'])

<section
    id="business-faq"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-faq-title"
    class="rounded-3xl bg-surface-2 px-4 py-10 sm:px-8 sm:py-14 lg:px-12"
>
    <div class="grid gap-8 lg:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)] lg:gap-14">
        <div class="business-reveal">
            <h2 id="business-faq-title" class="text-balance text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
                {{ $section['title'] }}
            </h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>

            <div class="mt-6 rounded-3xl border border-line bg-surface p-5">
                <h3 class="text-sm font-extrabold text-txt">{{ $section['support_title'] }}</h3>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ $section['support_description'] }}</p>
                <a href="{{ $section['support_cta']['url'] }}" class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ $section['support_cta']['label'] }}
                    <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                </a>
            </div>
        </div>

        <div class="business-reveal" style="--business-reveal-delay: 80ms" x-data="{ openFaq: 0 }">
            @foreach ($section['faqs'] as $index => $faq)
                <div class="business-faq-row border-b border-line" x-bind:class="{ 'is-open': openFaq === {{ $index }} }">
                    <h3>
                        <button
                            type="button"
                            x-on:click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                            x-bind:aria-expanded="openFaq === {{ $index }}"
                            aria-controls="business-faq-answer-{{ $index }}"
                            class="flex min-h-14 w-full items-center justify-between gap-4 py-3 text-left text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:text-base"
                        >
                            <span>{{ $faq['question'] }}</span>
                            <span class="business-faq-plus grid size-7 shrink-0 place-items-center rounded-full bg-surface text-muted" aria-hidden="true">
                                <x-lucide-plus class="size-3.5" />
                            </span>
                        </button>
                    </h3>
                    <div id="business-faq-answer-{{ $index }}" x-show="openFaq === {{ $index }}" x-cloak x-transition.opacity.duration.200ms>
                        <p class="max-w-2xl pb-4 text-sm leading-relaxed text-muted">{{ $faq['answer'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="business-reveal mt-12 flex flex-wrap items-center justify-between gap-5 rounded-3xl bg-primary-deep p-6 text-white sm:p-9">
        <div>
            <h3 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $section['cta_title'] }}</h3>
            <p class="mt-1 text-sm leading-relaxed text-white/85">{{ $section['cta_description'] }}</p>
        </div>
        <a href="{{ $section['cta_url'] }}" class="group inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-extrabold text-primary-deep shadow-lg transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep">
            {{ $section['cta_label'] }}
            <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
        </a>
    </div>
</section>
