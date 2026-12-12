@php
    $meta = (array) ($page['meta'] ?? []);
@endphp

<x-layouts::public :title="$meta['title'] ?? null" :description="$meta['description'] ?? null">
    <div class="mx-auto max-w-[1280px] space-y-8">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex items-center gap-2 text-xs font-semibold text-muted">
                <li><a href="{{ route('home') }}" class="rounded-sm hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-txt">{{ __('Help Center') }}</li>
            </ol>
        </nav>

        <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-9 text-white sm:px-9 sm:py-12 lg:px-12 lg:py-14" aria-labelledby="help-title">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-48 left-1/3 size-96 rounded-full bg-black/10 blur-3xl"></div>
                <div class="absolute inset-0 text-white/15 [background-image:radial-gradient(currentColor_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_75%_80%_at_50%_50%,black,transparent)]"></div>
            </div>

            <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_16rem] lg:items-end">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white">
                        <x-lucide-circle-help class="size-4" aria-hidden="true" />
                        {{ $page['eyebrow'] }}
                    </span>
                    <h1 id="help-title" class="mt-5 text-4xl font-extrabold leading-[1.03] tracking-tight sm:text-5xl lg:text-6xl">
                        {{ $page['title'] }}
                    </h1>
                    <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">
                        {{ $page['description'] }}
                    </p>

                    <form action="{{ route('help.index') }}" method="GET" role="search" class="mt-7 flex items-center gap-2 rounded-2xl bg-surface p-2 shadow-xl">
                        <label for="help-search" class="sr-only">{{ $page['search_label'] }}</label>
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-muted sm:size-11">
                            <x-lucide-search class="size-4" aria-hidden="true" />
                        </span>
                        <input
                            id="help-search"
                            type="search"
                            name="q"
                            value="{{ $searchTerm }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="{{ $page['search_placeholder'] }}"
                            class="min-h-11 min-w-0 flex-1 border-0 bg-transparent px-1 text-xs font-semibold text-txt outline-none placeholder:font-normal placeholder:text-muted focus:ring-0 sm:px-2 sm:text-sm"
                        >
                        @if (filled($selectedCategory))
                            <input type="hidden" name="category" value="{{ $selectedCategory }}">
                        @endif
                        <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary px-3 py-2.5 text-xs font-extrabold text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 sm:gap-2 sm:px-5 sm:text-sm">
                            {{ $page['search_button'] }}
                            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </button>
                    </form>

                    @if ($categories->isNotEmpty())
                        <div class="mt-5 flex flex-wrap items-center gap-2" aria-label="{{ __('Popular help topics') }}">
                            <span class="mr-1 text-xs font-bold text-white/75">{{ __('Explore:') }}</span>
                            @foreach ($categories->take(4) as $topic)
                                <a href="{{ route('help.index', ['category' => $topic]) }}" class="rounded-full border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                                    {{ $topic }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="hidden rounded-2xl border border-white/20 bg-white/10 p-5 backdrop-blur-sm lg:block" aria-label="{{ __('Help center summary') }}">
                    <span class="grid size-11 place-items-center rounded-xl bg-white/15">
                        <x-lucide-book-open class="size-5" aria-hidden="true" />
                    </span>
                    <p class="mt-4 text-2xl font-extrabold">{{ $faqs->count() }}</p>
                    <p class="mt-1 text-sm font-semibold text-white/80">{{ trans_choice('answer|answers', $faqs->count()) }} {{ __('for your current view') }}</p>
                    <p class="mt-4 border-t border-white/20 pt-4 text-xs leading-relaxed text-white/75">
                        {{ __('Clear information helps you make informed choices before and during an order.') }}
                    </p>
                </aside>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]" aria-labelledby="help-answers-title">
            <aside class="self-start rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <h2 class="px-2 text-xs font-extrabold uppercase tracking-[0.14em] text-muted">{{ $page['topics_title'] }}</h2>
                <nav aria-label="{{ __('Help topics') }}" class="mt-3 grid grid-cols-2 gap-1 sm:grid-cols-3 lg:grid-cols-1">
                    <a
                        href="{{ route('help.index', ['q' => $searchTerm ?: null]) }}"
                        @if (! filled($selectedCategory)) aria-current="page" @endif
                        class="flex min-h-11 items-center justify-between gap-3 rounded-xl px-3 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 {{ ! filled($selectedCategory) ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-surface-2 hover:text-txt' }}"
                    >
                        <span>{{ $page['all_topics'] }}</span>
                        <span class="text-xs tabular-nums">{{ $faqCount }}</span>
                    </a>
                    @foreach ($categories as $topic)
                        <a
                            href="{{ route('help.index', ['q' => $searchTerm ?: null, 'category' => $topic]) }}"
                            @if ($selectedCategory === $topic) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 {{ $selectedCategory === $topic ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-surface-2 hover:text-txt' }}"
                        >
                            {{ $topic }}
                        </a>
                    @endforeach
                </nav>
            </aside>

            <div class="min-w-0">
                <div class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ __('Help Center') }}</p>
                        <h2 id="help-answers-title" class="mt-2 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">
                            {{ $page['results_title'] }}
                        </h2>
                    </div>
                    <p class="text-sm font-semibold text-muted" aria-live="polite">
                        {{ $faqs->count() }} {{ trans_choice('answer|answers', $faqs->count()) }}
                    </p>
                </div>

                @if ($faqs->isNotEmpty())
                    <div class="mt-4 space-y-3">
                        @foreach ($faqs as $faq)
                            <details id="faq-{{ $faq->id }}" class="group scroll-mt-24 rounded-2xl border border-line bg-surface px-4 sm:px-5">
                                <summary class="flex min-h-16 cursor-pointer list-none items-center gap-4 py-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 [&::-webkit-details-marker]:hidden">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary" aria-hidden="true">
                                        <x-lucide-message-circle class="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-xs font-bold text-muted">{{ $faq->category }}</span>
                                        <span class="mt-1 block text-sm font-extrabold leading-snug text-txt sm:text-base">{{ $faq->question }}</span>
                                    </span>
                                    @if ($faq->is_featured)
                                        <span class="hidden rounded-full bg-primary/10 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary sm:inline-flex">{{ __('Popular') }}</span>
                                    @endif
                                    <x-lucide-chevron-down class="size-4 shrink-0 text-muted group-open:rotate-180" aria-hidden="true" />
                                </summary>
                                <div class="pb-5 pl-12 sm:pl-14">
                                    <p class="max-w-3xl text-sm leading-relaxed text-muted">{{ $faq->answer }}</p>
                                </div>
                            </details>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-dashed border-line bg-surface px-5 py-12 text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface-2 text-muted">
                            <x-lucide-search class="size-5" aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-lg font-extrabold text-txt">{{ $page['empty_title'] }}</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">{{ $page['empty_description'] }}</p>
                        @if (filled($searchTerm) || filled($selectedCategory))
                            <a href="{{ route('help.index') }}" class="mt-5 inline-flex min-h-10 items-center rounded-xl border border-line px-4 py-2 text-sm font-bold text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ $page['clear_filters'] }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-line bg-surface-2" aria-labelledby="help-support-title">
            <div class="grid gap-8 p-5 sm:p-8 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)] lg:items-center lg:p-10">
                <div>
                    <span class="inline-flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <x-lucide-headphones class="size-5" aria-hidden="true" />
                    </span>
                    <p class="mt-5 text-xs font-extrabold uppercase tracking-[0.14em] text-primary">{{ $page['support']['eyebrow'] }}</p>
                    <h2 id="help-support-title" class="mt-2 text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">
                        {{ $page['support']['title'] }}
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">{{ $page['support']['description'] }}</p>
                    <p class="mt-4 flex gap-2 text-xs leading-relaxed text-muted">
                        <x-lucide-shield-alert class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        <span>{{ $page['support']['safety_note'] }}</span>
                    </p>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    @if ($supportEnabled)
                        <div class="grid gap-3 sm:grid-cols-2">
                            @if ($supportEmail)
                                <a href="mailto:{{ $supportEmail }}" class="flex min-h-14 items-center gap-3 rounded-xl bg-surface-2 px-3 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                    <x-lucide-mail class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                    <span class="min-w-0">
                                        <span class="block text-[11px] font-bold text-muted">{{ $page['support']['email'] }}</span>
                                        <span class="block break-all text-xs font-extrabold text-txt">{{ $supportEmail }}</span>
                                    </span>
                                </a>
                            @endif
                            @if ($supportPhone && $supportPhoneLink)
                                <a href="tel:{{ $supportPhoneLink }}" class="flex min-h-14 items-center gap-3 rounded-xl bg-surface-2 px-3 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                    <x-lucide-phone class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                    <span class="min-w-0">
                                        <span class="block text-[11px] font-bold text-muted">{{ $page['support']['phone'] }}</span>
                                        <span class="block break-all text-xs font-extrabold text-txt">{{ $supportPhone }}</span>
                                    </span>
                                </a>
                            @endif
                            @if ($supportBusinessHours)
                                <div class="flex min-h-14 items-center gap-3 rounded-xl bg-surface-2 px-3 py-2 sm:col-span-2">
                                    <x-lucide-clock class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                    <span class="min-w-0">
                                        <span class="block text-[11px] font-bold text-muted">{{ $page['support']['hours'] }}</span>
                                        <span class="block text-xs font-extrabold text-txt">{{ $supportBusinessHours }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        @if (! $supportEmail && ! $supportPhone)
                            <p class="text-sm leading-relaxed text-muted">{{ $page['support']['no_contacts'] }}</p>
                        @endif

                        <a href="{{ $supportUrl }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-extrabold text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2">
                            {{ auth()->check() ? $page['support']['open_account'] : $page['support']['sign_in'] }}
                            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </a>
                    @else
                        <p class="text-sm leading-relaxed text-muted">{{ $page['support']['unavailable'] }}</p>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-layouts::public>
