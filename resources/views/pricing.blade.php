@php($page = (array) config('greenland.pricing_page', []))

<x-layouts::public :title="$page['meta']['title'] ?? null" :description="$page['meta']['description'] ?? null">
    <div class="mx-auto max-w-[1280px] space-y-8">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex items-center gap-2 text-xs font-semibold text-muted">
                <li><a href="{{ route('home') }}" class="rounded-sm hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-txt">{{ __('Pricing') }}</li>
            </ol>
        </nav>

        <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-9 text-white sm:px-9 sm:py-12 lg:px-12 lg:py-14" aria-labelledby="pricing-hero-title">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-48 left-1/3 size-96 rounded-full bg-black/10 blur-3xl"></div>
                <div class="absolute inset-0 text-white/15 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_75%_80%_at_50%_50%,black,transparent)]"></div>
            </div>

            <div class="relative grid items-center gap-9 lg:grid-cols-[minmax(0,1.1fr)_minmax(18rem,.7fr)] lg:gap-14">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white">
                        <x-lucide-tag class="size-4" aria-hidden="true" />
                        {{ $page['hero']['eyebrow'] }}
                    </span>
                    <h1 id="pricing-hero-title" class="mt-5 text-balance text-4xl font-extrabold leading-[1.03] tracking-tight sm:text-5xl lg:text-6xl">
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

                <aside class="rounded-3xl border border-white/20 bg-white/10 p-5 shadow-2xl backdrop-blur-sm sm:p-6" aria-label="{{ __('Seller plan highlights') }}">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/15">
                            <x-lucide-shield-check class="size-5" aria-hidden="true" />
                        </span>
                        <p class="text-sm font-extrabold">{{ __('Compare with confidence') }}</p>
                    </div>
                    <ul class="mt-5 space-y-3">
                        @foreach ([
                            __('Subscription price and billing period'),
                            __('Seller commission shown separately'),
                            __('Plan limits and included seller tools'),
                        ] as $highlight)
                            <li class="flex items-start gap-3 text-sm leading-relaxed text-white/85">
                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-white/15">
                                    <x-lucide-check class="size-3" stroke-width="3" aria-hidden="true" />
                                </span>
                                <span>{{ $highlight }}</span>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            </div>
        </section>

        <section id="seller-plans" class="scroll-mt-24" aria-labelledby="pricing-plans-title">
            <div class="mx-auto max-w-3xl text-center">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['plans']['eyebrow'] }}</p>
                <h2 id="pricing-plans-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['plans']['title'] }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $page['plans']['description'] }}</p>
            </div>

            @if ($plans->isNotEmpty())
                <div class="mt-7 grid items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($plans as $plan)
                        <x-pricing.plan-card
                            :plan="$plan"
                            :cta-url="$page['hero']['primary_cta']['url']"
                            :cta-label="$page['plans']['cta_label']"
                        />
                    @endforeach
                </div>
            @else
                <div class="mt-7 rounded-3xl border border-line bg-surface px-5 py-10 text-center sm:px-8">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-primary/10 text-primary">
                        <x-lucide-tags class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="mt-4 text-xl font-extrabold text-txt">{{ $page['plans']['empty_title'] }}</h3>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ $page['plans']['empty_description'] }}</p>
                </div>
            @endif

            <p class="mt-4 text-center text-xs leading-relaxed text-muted">{{ $page['plans']['billing_note'] }}</p>
        </section>

        <section class="rounded-3xl bg-surface-2 px-5 py-8 sm:px-8 sm:py-10 lg:px-10" aria-labelledby="pricing-fees-title">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['fees']['eyebrow'] }}</p>
                <h2 id="pricing-fees-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['fees']['title'] }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">{{ $page['fees']['description'] }}</p>
            </div>

            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($page['fees']['items'] as $item)
                    <article class="rounded-2xl border border-line bg-surface p-5">
                        <span class="grid size-10 place-items-center rounded-xl bg-primary/10 text-primary">
                            <x-lucide-circle-help class="size-5" aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-base font-extrabold text-txt">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $item['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mx-auto w-full max-w-4xl" aria-labelledby="pricing-faq-title">
            <div class="text-center">
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ __('Good to know') }}</p>
                <h2 id="pricing-faq-title" class="mt-2 text-balance text-3xl font-extrabold tracking-tight text-txt sm:text-4xl">{{ $page['faq']['title'] }}</h2>
            </div>
            <div class="mt-6 space-y-3">
                @foreach ($page['faq']['items'] as $faq)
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

        <p class="pb-2 text-xs leading-relaxed text-muted">{{ $page['disclaimer'] }}</p>
    </div>
</x-layouts::public>
