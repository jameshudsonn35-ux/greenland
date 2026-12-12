@props(['section'])

<section
    id="crypto-features"
    data-source="{{ $section['source'] }}"
    aria-labelledby="crypto-features-title"
    {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-3xl bg-surface-2 px-5 py-10 sm:px-10 sm:py-14 lg:px-14']) }}
    x-data="{ audience: 'buyer' }"
>
    <div class="crypto-reveal flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <h2 id="crypto-features-title" class="text-balance text-3xl font-extrabold leading-[1.06] tracking-tight text-txt sm:text-4xl lg:text-5xl">{{ $section['title'] }}</h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
        </div>

        <div class="inline-flex rounded-xl border border-line bg-surface p-1" role="group" aria-label="{{ __('Audience') }}">
            @foreach (['buyer', 'seller'] as $audience)
                <button
                    type="button"
                    x-on:click="audience = '{{ $audience }}'"
                    x-bind:aria-pressed="audience === '{{ $audience }}'"
                    class="min-h-10 rounded-lg px-4 text-xs font-bold text-muted transition aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                >{{ $section['audiences'][$audience] }}</button>
            @endforeach
        </div>
    </div>

    @foreach (['buyer', 'seller'] as $audience)
        <div
            x-show="audience === '{{ $audience }}'"
            x-cloak
            x-transition.opacity.duration.200ms
            class="crypto-feature-grid crypto-transition mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            aria-live="polite"
        >
            @foreach ($section['cards'][$audience] as $index => $feature)
                <article class="crypto-feature-card rounded-2xl border border-line bg-surface p-5" style="--crypto-card-index: {{ $index }}">
                    <span class="grid size-11 place-items-center rounded-xl bg-primary-soft text-primary">
                        <x-dynamic-component :component="'lucide-'.$feature['icon']" class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="mt-4 text-base font-extrabold text-txt">{{ $feature['title'] }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ $feature['text'] }}</p>
                </article>
            @endforeach
        </div>
    @endforeach
</section>
