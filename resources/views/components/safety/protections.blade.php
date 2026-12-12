@props(['section'])

<section id="safety-protections" data-source="{{ $section['source'] }}" aria-labelledby="safety-protections-title" class="rounded-3xl border border-line bg-surface px-5 py-9 sm:px-8 sm:py-11 lg:px-10">
    <div class="max-w-3xl">
        <span class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ $section['eyebrow'] }}</span>
        <h2 id="safety-protections-title" class="mt-3 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $section['title'] }}</h2>
        <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="mt-7 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($section['items'] as $item)
            <article class="rounded-2xl border border-line bg-surface-2 p-5">
                <span class="grid size-11 place-items-center rounded-2xl bg-primary-soft text-primary">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                </span>
                <h3 class="mt-4 text-base font-extrabold text-txt">{{ $item['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
            </article>
        @endforeach
    </div>

    @if (filled($section['disclaimer']))
        <p class="mt-5 rounded-2xl border border-warning/30 bg-warning-soft px-4 py-3 text-xs leading-relaxed text-warning-ink">
            <span class="font-extrabold">{{ __('Please note:') }}</span>
            {{ $section['disclaimer'] }}
        </p>
    @endif
</section>
