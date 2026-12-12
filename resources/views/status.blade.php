@php($page = (array) config('greenland.status_page', []))

<x-layouts::public :title="$page['meta']['title'] ?? null" :description="$page['meta']['description'] ?? null">
    <div class="mx-auto max-w-[1280px] space-y-8">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex items-center gap-2 text-xs font-semibold text-muted">
                <li><a href="{{ route('home') }}" class="rounded-sm hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-txt">{{ __('System status') }}</li>
            </ol>
        </nav>

        <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-9 text-white sm:px-9 sm:py-12 lg:px-12 lg:py-14" aria-labelledby="status-hero-title">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-48 left-1/3 size-96 rounded-full bg-black/10 blur-3xl"></div>
                <div class="absolute inset-0 text-white/15 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_75%_80%_at_50%_50%,black,transparent)]"></div>
            </div>

            <div class="relative grid items-center gap-9 lg:grid-cols-[minmax(0,1.05fr)_minmax(20rem,.75fr)] lg:gap-14">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white">
                        <x-lucide-activity class="size-4" aria-hidden="true" />
                        {{ $page['hero']['eyebrow'] }}
                    </span>
                    <h1 id="status-hero-title" class="mt-5 text-balance text-4xl font-extrabold leading-[1.03] tracking-tight sm:text-5xl lg:text-6xl">
                        {{ $page['hero']['title'] }}
                    </h1>
                    <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">
                        {{ $page['hero']['description'] }}
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ $page['support']['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-primary-deep hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            {{ $page['support']['primary_cta']['label'] }}
                            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ $page['support']['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl border border-white/30 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            {{ $page['support']['secondary_cta']['label'] }}
                        </a>
                    </div>
                </div>

                <aside class="rounded-3xl border border-white/20 bg-white/10 p-5 shadow-2xl backdrop-blur-sm sm:p-6" aria-labelledby="monitoring-notice-title">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-300/15 text-amber-100">
                            <x-lucide-circle-help class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <span class="inline-flex rounded-full border border-amber-100/25 bg-amber-100/10 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-amber-50">
                                {{ __('Monitoring unavailable') }}
                            </span>
                            <h2 id="monitoring-notice-title" class="mt-3 text-lg font-extrabold leading-snug">{{ $page['hero']['notice_title'] }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-white/75">{{ $page['hero']['notice_description'] }}</p>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <section class="rounded-3xl border border-line bg-surface px-5 py-8 sm:px-8 sm:py-10 lg:px-10" aria-labelledby="status-coverage-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['coverage']['eyebrow'] }}</p>
                    <h2 id="status-coverage-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['coverage']['title'] }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $page['coverage']['description'] }}</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-line bg-surface-2 px-3 py-2 text-xs font-bold text-muted">
                    <span class="size-2 rounded-full bg-muted/60" aria-hidden="true"></span>
                    {{ __('No live checks') }}
                </span>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($page['coverage']['items'] as $area)
                    <article class="rounded-2xl border border-line bg-surface-2/60 p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                <x-dynamic-component :component="'lucide-'.$area['icon']" class="size-5" aria-hidden="true" />
                            </span>
                            <span class="rounded-full border border-line bg-surface px-2 py-1 text-[10px] font-extrabold text-muted">{{ $page['coverage']['status_label'] }}</span>
                        </div>
                        <h3 class="mt-4 text-base font-extrabold text-txt">{{ $area['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $area['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,.7fr)]" aria-labelledby="status-incidents-title">
            <div class="rounded-3xl border border-line bg-surface p-5 sm:p-7 lg:p-8">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['incidents']['eyebrow'] }}</p>
                <h2 id="status-incidents-title" class="mt-2 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ $page['incidents']['title'] }}</h2>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">{{ $page['incidents']['description'] }}</p>

                <div class="mt-6 flex items-start gap-4 rounded-2xl border border-dashed border-line bg-surface-2/60 p-4 sm:p-5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface text-muted">
                        <x-lucide-clock class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h3 class="font-extrabold text-txt">{{ $page['incidents']['empty_title'] }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ $page['incidents']['empty_description'] }}</p>
                    </div>
                </div>
            </div>

            <aside class="flex flex-col rounded-3xl bg-surface-2 p-5 sm:p-7 lg:p-8" aria-labelledby="status-support-title">
                <span class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary">
                    <x-lucide-headphones class="size-5" aria-hidden="true" />
                </span>
                <p class="mt-5 text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['support']['eyebrow'] }}</p>
                <h2 id="status-support-title" class="mt-2 text-xl font-extrabold tracking-tight text-txt">{{ $page['support']['title'] }}</h2>
                <p class="mt-3 flex-1 text-sm leading-relaxed text-muted">{{ $page['support']['description'] }}</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ $page['support']['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-bold text-primary-foreground hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ $page['support']['primary_cta']['label'] }}
                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ $page['support']['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl border border-line bg-surface px-4 py-3 text-sm font-bold text-txt hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ $page['support']['secondary_cta']['label'] }}
                    </a>
                </div>
            </aside>
        </section>

        <p class="pb-2 text-xs leading-relaxed text-muted">{{ $page['disclaimer'] }}</p>
    </div>
</x-layouts::public>
