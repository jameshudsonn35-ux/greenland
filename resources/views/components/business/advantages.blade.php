@props(['section'])

<section
    id="business-advantages"
    data-source="{{ $section['source'] }}"
    aria-labelledby="business-advantages-title"
    class="rounded-3xl border border-line bg-surface px-4 py-10 sm:px-8 sm:py-14 lg:px-12"
>
    <div class="business-reveal mx-auto max-w-2xl text-center">
        <h2 id="business-advantages-title" class="text-balance text-3xl font-extrabold leading-[1.08] tracking-tight text-txt sm:text-4xl lg:text-5xl">
            {{ $section['title'] }}
        </h2>
        <p class="mx-auto mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">{{ $section['description'] }}</p>
    </div>

    <div class="business-reveal mt-9" role="table" aria-label="{{ __('Greenland for business compared with doing it yourself') }}">
        <div class="hidden grid-cols-[minmax(0,.9fr)_minmax(0,1.3fr)_minmax(0,1fr)] items-stretch md:grid" role="row">
            <span class="px-4 py-3 text-xs font-bold text-muted" role="columnheader">{{ __('What you need') }}</span>
            <span class="rounded-t-2xl bg-primary px-4 py-3 text-xs font-extrabold text-primary-foreground" role="columnheader">{{ __('Greenland for business') }}</span>
            <span class="px-4 py-3 text-xs font-bold text-muted" role="columnheader">{{ __('Doing it yourself') }}</span>
        </div>

        @foreach ($section['rows'] as $row)
            <div class="business-comparison-row mb-3 grid overflow-hidden rounded-2xl border border-line bg-surface md:mb-0 md:grid-cols-[minmax(0,.9fr)_minmax(0,1.3fr)_minmax(0,1fr)] md:rounded-none md:border-0 md:border-b" role="row">
                <span class="flex flex-col gap-1 px-4 py-3 text-sm font-extrabold text-txt md:justify-center md:py-4" role="rowheader">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-muted md:hidden">{{ __('What you need') }}</span>
                    {{ $row['title'] }}
                </span>
                <span class="flex items-start gap-2 border-y border-line bg-primary-soft px-4 py-3 text-sm font-semibold text-primary-ink md:items-center md:border-x md:border-y-0 md:border-primary/20 md:py-4" role="cell">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-primary md:hidden">{{ __('Greenland') }}</span>
                    <span class="grid size-5 shrink-0 place-items-center rounded-full bg-primary text-primary-foreground">
                        <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                    </span>
                    <span>{{ $row['greenland'] }}</span>
                </span>
                <span class="flex flex-col gap-1 px-4 py-3 text-sm text-muted md:justify-center md:py-4" role="cell">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-muted md:hidden">{{ __('On your own') }}</span>
                    {{ $row['diy'] }}
                </span>
            </div>
        @endforeach

        @if ($section['rows'] !== [])
            <div class="hidden h-2 rounded-b-xl bg-primary/10 md:block"></div>
        @endif
    </div>

    <p class="mt-4 text-xs leading-relaxed text-muted">{{ $section['disclaimer'] }}</p>
</section>
