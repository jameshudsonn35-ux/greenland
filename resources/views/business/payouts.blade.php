@php($page = (array) config('greenland.business_payouts_page', []))

<x-layouts::public :title="$page['meta']['title'] ?? null" :description="$page['meta']['description'] ?? null">
    <div class="mx-auto max-w-[1280px] space-y-8">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex items-center gap-2 text-xs font-semibold text-muted">
                <li><a href="{{ route('home') }}" class="rounded-sm hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('business') }}" class="rounded-sm hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Business') }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-txt">{{ __('Payouts') }}</li>
            </ol>
        </nav>

        <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-9 text-white sm:px-9 sm:py-12 lg:px-12 lg:py-14" aria-labelledby="payouts-title">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-48 left-1/3 size-96 rounded-full bg-black/10 blur-3xl"></div>
                <div class="absolute inset-0 text-white/15 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_75%_80%_at_50%_50%,black,transparent)]"></div>
            </div>

            <div class="relative grid items-center gap-9 lg:grid-cols-[minmax(0,1.05fr)_minmax(19rem,.75fr)] lg:gap-14">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white">
                        <x-lucide-wallet class="size-4" aria-hidden="true" />
                        {{ $page['hero']['eyebrow'] }}
                    </span>
                    <h1 id="payouts-title" class="mt-5 text-balance text-4xl font-extrabold leading-[1.03] tracking-tight sm:text-5xl lg:text-6xl">
                        {{ $page['hero']['title'] }}
                    </h1>
                    <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">
                        {{ $page['hero']['description'] }}
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ $page['hero']['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-primary-deep hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            {{ $page['hero']['primary_cta']['label'] }}
                            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ $page['hero']['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl border border-white/30 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            {{ $page['hero']['secondary_cta']['label'] }}
                        </a>
                    </div>
                </div>

                <aside class="rounded-3xl border border-white/20 bg-white/10 p-4 shadow-2xl backdrop-blur-sm sm:p-5" aria-label="{{ __('Illustrative payout activity preview') }}">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-extrabold">{{ $page['preview']['label'] }}</p>
                        <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-white/80">{{ $page['preview']['badge'] }}</span>
                    </div>

                    <div class="mt-4 rounded-2xl border border-white/15 bg-black/10 p-4">
                        <p class="text-xs font-semibold text-white/70">{{ $page['preview']['balance_label'] }}</p>
                        <p class="mt-1 text-lg font-extrabold leading-snug">{{ $page['preview']['balance_value'] }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-white/70">{{ $page['preview']['balance_note'] }}</p>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                        <div class="flex items-start gap-3 rounded-2xl border border-white/15 bg-white/10 p-3.5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/15">
                                <x-lucide-shield-check class="size-4" aria-hidden="true" />
                            </span>
                            <span>
                                <span class="block text-[11px] font-semibold text-white/70">{{ $page['preview']['destination_label'] }}</span>
                                <span class="mt-0.5 block text-xs font-extrabold">{{ $page['preview']['destination_value'] }}</span>
                            </span>
                        </div>
                        <div class="flex items-start gap-3 rounded-2xl border border-white/15 bg-white/10 p-3.5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/15">
                                <x-lucide-globe class="size-4" aria-hidden="true" />
                            </span>
                            <span>
                                <span class="block text-[11px] font-semibold text-white/70">{{ $page['preview']['status_label'] }}</span>
                                <span class="mt-0.5 block text-xs font-extrabold">{{ $page['preview']['status_value'] }}</span>
                            </span>
                        </div>
                    </div>

                    <p class="mt-4 border-t border-white/15 pt-3 text-[11px] leading-relaxed text-white/70">{{ $page['preview']['note'] }}</p>
                </aside>
            </div>
        </section>

        <section aria-labelledby="payout-benefits-title">
            <div class="max-w-2xl">
                <h2 id="payout-benefits-title" class="text-balance text-3xl font-extrabold leading-tight tracking-tight text-txt sm:text-4xl">
                    {{ $page['benefits']['title'] }}
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $page['benefits']['description'] }}</p>
            </div>

            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($page['benefits']['items'] as $item)
                    <article class="rounded-3xl border border-line bg-surface p-5 sm:p-6">
                        <span class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-lg font-extrabold tracking-tight text-txt">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section id="payout-flow" class="scroll-mt-24 rounded-3xl bg-surface-2 px-5 py-8 sm:px-8 sm:py-10 lg:px-10" aria-labelledby="payout-flow-title">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ __('Designed for clarity') }}</p>
                <h2 id="payout-flow-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['flow']['title'] }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $page['flow']['description'] }}</p>
            </div>

            <ol class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($page['flow']['steps'] as $step)
                    <li class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                        <span class="grid size-9 place-items-center rounded-xl bg-primary text-sm font-extrabold text-primary-foreground">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-4 text-base font-extrabold text-txt">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="grid gap-6 overflow-hidden rounded-3xl border border-line bg-surface lg:grid-cols-[minmax(0,1fr)_minmax(18rem,.75fr)]" aria-labelledby="payout-availability-title">
            <div class="p-5 sm:p-8 lg:p-10">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['availability']['eyebrow'] }}</p>
                <h2 id="payout-availability-title" class="mt-3 max-w-2xl text-balance text-3xl font-extrabold leading-tight tracking-tight text-txt sm:text-4xl">{{ $page['availability']['title'] }}</h2>
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">{{ $page['availability']['description'] }}</p>
            </div>
            <ul class="grid content-center gap-3 bg-surface-2 p-5 sm:p-8 lg:p-9">
                @foreach ($page['availability']['items'] as $item)
                    <li class="flex items-start gap-3 rounded-2xl border border-line bg-surface p-4 text-sm font-semibold leading-relaxed text-txt">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
                            <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                        </span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mx-auto w-full max-w-4xl" aria-labelledby="payout-faq-title">
            <div class="text-center">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ __('Good to know') }}</p>
                <h2 id="payout-faq-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['faqs']['title'] }}</h2>
            </div>
            <div class="mt-6 space-y-3">
                @foreach ($page['faqs']['items'] as $faq)
                    <details class="group rounded-2xl border border-line bg-surface px-4 sm:px-5">
                        <summary class="flex min-h-16 cursor-pointer list-none items-center gap-4 py-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 [&::-webkit-details-marker]:hidden">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary" aria-hidden="true">
                                <x-lucide-message-circle class="size-4" />
                            </span>
                            <span class="flex-1 text-sm font-extrabold leading-snug text-txt sm:text-base">{{ $faq['question'] }}</span>
                            <x-lucide-chevron-down class="size-4 shrink-0 text-muted group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="pb-5 pl-13 text-sm leading-relaxed text-muted">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-8 text-white sm:px-8 sm:py-10 lg:px-10" aria-labelledby="payout-cta-title">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-2xl">
                    <h2 id="payout-cta-title" class="text-balance text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $page['cta']['title'] }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-white/80 sm:text-base">{{ $page['cta']['description'] }}</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-3">
                    <a href="{{ $page['cta']['primary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 py-3 text-sm font-bold text-primary-deep hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        {{ $page['cta']['primary_cta']['label'] }}
                    </a>
                    <a href="{{ $page['cta']['secondary_cta']['url'] }}" class="inline-flex min-h-11 items-center rounded-xl border border-white/30 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        {{ $page['cta']['secondary_cta']['label'] }}
                    </a>
                </div>
            </div>
        </section>

        <p class="pb-2 text-xs leading-relaxed text-muted">{{ $page['disclaimer'] }}</p>
    </div>
</x-layouts::public>
