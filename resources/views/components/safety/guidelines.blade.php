@props(['section'])

<section id="safety-guidelines" data-source="{{ $section['source'] }}" aria-labelledby="safety-guidelines-title" class="rounded-3xl border border-line bg-surface px-5 py-9 sm:px-8 sm:py-11 lg:px-10">
    <div class="max-w-3xl">
        <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
        <h2 id="safety-guidelines-title" class="mt-3 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $section['title'] }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="mt-7 grid gap-3 md:grid-cols-2">
        @foreach ($section['items'] as $item)
            <article class="flex gap-4 rounded-2xl border border-line bg-surface-2 p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-surface text-primary">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-txt">{{ $item['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
