@props(['service'])

<div class="space-y-5" data-source="{{ $service['source'] }}">
    <section class="relative overflow-hidden rounded-3xl border border-line bg-surface-2 px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="service-category-title">
        <div class="pointer-events-none absolute -right-20 -top-24 size-80 rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(18rem,0.8fr)] lg:items-center lg:gap-12">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-bold text-muted">
                    <span class="size-2 rounded-full bg-primary" aria-hidden="true"></span>
                    {{ $service['eyebrow'] }}
                </span>
                <h1 id="service-category-title" class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-txt sm:text-5xl lg:text-6xl">
                    {{ $service['title'] }}
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-relaxed text-muted sm:text-lg">
                    {{ $service['description'] }}
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ $service['primary_cta']['url'] }}" class="group inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white transition hover:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2">
                        {{ $service['primary_cta']['label'] }}
                        <x-lucide-arrow-down class="size-4 transition-transform group-hover:translate-y-0.5" aria-hidden="true" />
                    </a>
                    <a href="{{ $service['secondary_cta']['url'] }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-line bg-surface px-5 py-3 text-sm font-bold text-txt transition hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ $service['secondary_cta']['label'] }}
                    </a>
                </div>
            </div>

            <aside class="rounded-3xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-label="{{ __('Example service overview') }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-white" style="background-color: {{ $service['service']['tone'] }}">
                            <x-dynamic-component :component="'lucide-'.$service['service']['icon']" class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-muted">{{ __('Service overview') }}</p>
                            <h2 class="mt-1 text-lg font-extrabold text-txt">{{ $service['service']['name'] }}</h2>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-primary/10 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary">{{ __('Example') }}</span>
                </div>

                @if ($service['service']['description'] !== '')
                    <p class="mt-4 text-sm leading-relaxed text-muted">{{ $service['service']['description'] }}</p>
                @endif

                @if ($service['service']['price'] !== '')
                    <p class="mt-4 rounded-xl bg-surface-2 px-3.5 py-3 text-sm text-txt">
                        <span class="font-bold">{{ __('Sample price') }}:</span>
                        <span>{{ $service['service']['price'] }}</span>
                    </p>
                @endif

                @if ($service['service']['flow'] !== [])
                    <ol class="mt-5 grid gap-2 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3" aria-label="{{ __('Example service steps') }}">
                        @foreach ($service['service']['flow'] as $step)
                            <li class="flex items-center gap-2 rounded-xl border border-line bg-surface px-3 py-2.5 text-xs font-semibold text-txt">
                                <x-dynamic-component :component="'lucide-'.$step['icon']" class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                <span>{{ $step['label'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <p class="mt-4 text-xs leading-relaxed text-muted">
                    {{ __('Example content only. Confirm current price, availability and terms on the actual offer.') }}
                </p>
            </aside>
        </div>
    </section>

    <section id="service-listings" class="scroll-mt-24 rounded-3xl bg-surface-2 px-5 py-10 sm:px-8 sm:py-12 lg:px-12" aria-labelledby="service-listings-title"
             x-data="{
                 listings: @js($service['listings']),
                 search: '',
                 activeType: 'all',
                 matches(listing) {
                     const query = this.search.trim().toLowerCase();

                     return (this.activeType === 'all' || listing.type === this.activeType)
                         && (!query || `${listing.title} ${listing.detail} ${listing.type}`.toLowerCase().includes(query));
                 },
             }">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Preview catalog') }}</p>
                <h2 id="service-listings-title" class="mt-2 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ __('Explore example options') }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted">
                    {{ __('These illustrative options show the kind of details to compare. They are not live provider offers.') }}
                </p>
            </div>

            <label class="block w-full lg:max-w-sm">
                <span class="sr-only">{{ __('Search example options') }}</span>
                <span class="flex min-h-12 items-center gap-3 rounded-xl border border-line bg-surface px-3.5 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                    <x-lucide-search class="size-4 shrink-0 text-muted" aria-hidden="true" />
                    <input type="search" x-model="search" class="min-w-0 flex-1 border-0 bg-transparent text-sm text-txt outline-none placeholder:text-muted focus:ring-0" placeholder="{{ __('Search example options') }}">
                </span>
            </label>
        </div>

        @if ($service['listings'] !== [])
            <div class="mt-6 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter example options') }}">
                <button type="button" x-on:click="activeType = 'all'" x-bind:aria-pressed="activeType === 'all'"
                        class="min-h-10 rounded-full border border-line bg-surface px-4 py-2 text-xs font-bold text-muted transition hover:border-primary/40 hover:text-txt aria-pressed:border-primary aria-pressed:bg-primary/10 aria-pressed:text-primary">
                    {{ __('All options') }}
                </button>
                @foreach (collect($service['listings'])->pluck('type')->unique() as $type)
                    <button type="button" x-on:click="activeType = @js($type)" x-bind:aria-pressed="activeType === @js($type)"
                            class="min-h-10 rounded-full border border-line bg-surface px-4 py-2 text-xs font-bold text-muted transition hover:border-primary/40 hover:text-txt aria-pressed:border-primary aria-pressed:bg-primary/10 aria-pressed:text-primary">
                        {{ $type }}
                    </button>
                @endforeach
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                @foreach ($service['listings'] as $listing)
                    <article x-show="matches(@js($listing))" x-cloak class="flex h-full flex-col rounded-2xl border border-line bg-surface p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <span class="rounded-full bg-primary/10 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary">{{ $listing['type'] }}</span>
                            <span class="rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-muted">{{ __('Demo') }}</span>
                        </div>
                        <h3 class="mt-4 text-lg font-extrabold text-txt">{{ $listing['title'] }}</h3>
                        <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $listing['detail'] }}</p>
                        <div class="mt-5 flex flex-wrap items-end justify-between gap-3 border-t border-line pt-4">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wide text-muted">{{ __('Indicative pricing') }}</p>
                                <p class="mt-1 text-sm font-extrabold text-txt">{{ $listing['price'] }}</p>
                            </div>
                            <a href="#service-details" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-line px-3.5 py-2 text-xs font-bold text-txt transition hover:border-primary/40 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ __('Compare terms') }}
                                <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <p x-show="!listings.some((listing) => matches(listing))" x-cloak role="status" class="mt-5 rounded-2xl border border-dashed border-line bg-surface px-5 py-8 text-center text-sm text-muted">
                {{ __('No example options match your search. Try another term or filter.') }}
            </p>
        @else
            <p class="mt-5 rounded-2xl border border-dashed border-line bg-surface px-5 py-8 text-center text-sm text-muted" role="status">
                {{ __('No example options are available for this category yet.') }}
            </p>
        @endif

        <p class="mt-5 text-xs leading-relaxed text-muted">
            {{ __('Live providers, availability, checkout and fulfillment are not connected in this preview.') }}
        </p>
    </section>

    <section id="service-details" class="scroll-mt-24 rounded-3xl border border-line bg-surface px-5 py-10 sm:px-8 sm:py-12 lg:px-12" aria-labelledby="service-details-title">
        <div class="max-w-2xl">
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Before you choose') }}</p>
            <h2 id="service-details-title" class="mt-2 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $service['comparison_title'] }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-muted">{{ $service['comparison_description'] }}</p>
        </div>

        @if ($service['comparison'] !== [])
            <div class="mt-7 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($service['comparison'] as $index => $item)
                    <article class="rounded-2xl border border-line bg-surface-2 p-5">
                        <span class="grid size-8 place-items-center rounded-xl bg-primary/10 text-xs font-extrabold text-primary" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-4 text-sm font-extrabold text-txt">{{ $item['label'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['detail'] }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-3xl bg-surface-2 px-5 py-10 sm:px-8 sm:py-12 lg:px-12" aria-labelledby="service-steps-title">
        <div class="max-w-2xl">
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('A clear path') }}</p>
            <h2 id="service-steps-title" class="mt-2 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ __('How to approach this service') }}</h2>
        </div>

        @if ($service['steps'] !== [])
            <ol class="mt-7 grid gap-4 md:grid-cols-3">
                @foreach ($service['steps'] as $index => $step)
                    <li class="rounded-2xl border border-line bg-surface p-5 sm:p-6">
                        <span class="grid size-10 place-items-center rounded-xl bg-primary text-sm font-extrabold text-white" aria-hidden="true">{{ $index + 1 }}</span>
                        <h3 class="mt-4 text-base font-extrabold text-txt">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $step['detail'] }}</p>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-primary/20 bg-primary/5 p-4 sm:p-5" role="note">
            <x-lucide-shield-check class="mt-0.5 size-5 shrink-0 text-primary" aria-hidden="true" />
            <p class="text-sm leading-relaxed text-txt">{{ $service['notice'] }}</p>
        </div>
    </section>

    @if ($service['faqs'] !== [])
        <section class="rounded-3xl border border-line bg-surface px-5 py-10 sm:px-8 sm:py-12 lg:px-12" aria-labelledby="service-faq-title">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Good to know') }}</p>
                <h2 id="service-faq-title" class="mt-2 text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ __('Questions about this service?') }}</h2>
            </div>
            <div class="mt-6 divide-y divide-line border-y border-line">
                @foreach ($service['faqs'] as $faq)
                    <details class="group py-4">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 rounded-lg text-left text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            {{ $faq['question'] }}
                            <x-lucide-chevron-down class="size-4 shrink-0 text-muted transition-transform group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="max-w-3xl pb-2 pr-8 text-sm leading-relaxed text-muted">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    <section class="flex flex-col gap-5 rounded-3xl bg-primary px-5 py-8 text-white sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-12" aria-labelledby="service-category-cta-title">
        <div class="max-w-2xl">
            <h2 id="service-category-cta-title" class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ __('Explore the full Greenland services catalog.') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-white/85">{{ __('Compare categories and read the safety guidance before choosing an offer.') }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $service['secondary_cta']['url'] }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-extrabold text-primary transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                {{ $service['secondary_cta']['label'] }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
            <a href="{{ route('safety') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/40 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                {{ __('Safety and rules') }}
            </a>
        </div>
    </section>
</div>
