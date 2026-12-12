@php
    $layout = auth()->check() ? config('marketplace.layouts.member') : config('p2p.layout');
    $siteName = app(\App\Support\SiteHead::class)->siteName();
    $help = config('giftcards.help');
    $safetyNotice = config('giftcards.market.safety_notice');
@endphp

<x-dynamic-component :component="$layout" :title="__($help['page_title'])">
    <div class="space-y-6" x-data="{ safetyOpen: false }" x-on:keydown.escape.window="safetyOpen = false">
        <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                    <div class="absolute inset-8 rounded-full border border-white/10"></div>
                    <div class="absolute inset-16 rounded-full border border-white/10"></div>
                    <div class="absolute inset-24 rounded-full border border-white/10"></div>
                </div>
                <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
                <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
            </div>
            <div class="relative max-w-3xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-lucide-shield-check class="size-3.5" aria-hidden="true" />
                    {{ __($help['hero_label'], ['site_name' => $siteName]) }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-[1.06] tracking-tight text-white sm:text-4xl">{{ __($help['page_title']) }}</h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __($help['hero_description'], ['site_name' => $siteName]) }}</p>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    <a href="{{ route('giftcards.marketplace') }}" wire:navigate class="group inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 text-sm font-extrabold text-primary-deep shadow-sm transition hover:bg-white/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        {{ __($help['browse_offers_label']) }}
                        <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                    </a>
                    @auth
                        <a href="{{ route('giftcards.orders') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            {{ __($help['my_orders_label']) }}
                            <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ route('giftcards.merchant-offers') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            {{ __($help['sell_card_label']) }}
                            <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                        </a>
                    @endauth
                    <button type="button" x-on:click="safetyOpen = true" aria-haspopup="dialog" aria-controls="gift-card-help-safety-modal" :aria-expanded="safetyOpen.toString()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <x-lucide-shield-alert class="size-4" aria-hidden="true" />
                        {{ __($help['safety_heading']) }}
                    </button>
                </div>
            </div>
        </header>

        <section aria-labelledby="gift-card-steps-title">
            <h2 id="gift-card-steps-title" class="mb-3 text-lg font-extrabold text-txt">{{ __($help['steps_heading']) }}</h2>
            <ol class="grid gap-3 sm:grid-cols-2">
                @foreach (config('giftcards.steps') as $index => [$title, $description])
                    <li class="flex gap-4 rounded-2xl border border-line bg-surface p-5">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-sm font-extrabold text-primary">{{ $index + 1 }}</span>
                        <div>
                            <h3 class="text-sm font-extrabold text-txt">{{ __($title, ['site_name' => $siteName]) }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __($description, ['site_name' => $siteName]) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div x-show="safetyOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[110] flex items-end justify-center sm:items-center sm:p-4" role="presentation">
            <button type="button" x-on:click="safetyOpen = false" class="absolute inset-0 bg-black/55 backdrop-blur-sm" aria-label="{{ __('Close safety guide') }}"></button>
            <section x-show="safetyOpen" x-trap.noscroll="safetyOpen" x-transition role="dialog" aria-modal="true" aria-labelledby="gift-card-help-safety-title" id="gift-card-help-safety-modal" class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-[var(--shadow-lift)] sm:rounded-2xl">
                <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning/15 text-warning ring-1 ring-warning/20" aria-hidden="true">
                            <x-lucide-shield-alert class="size-5" />
                        </span>
                        <div>
                            <p class="text-[10px] font-extrabold uppercase tracking-[.12em] text-warning">{{ __($help['safety_kicker']) }}</p>
                            <h2 id="gift-card-help-safety-title" class="text-base font-extrabold tracking-tight text-txt">{{ __($help['safety_heading']) }}</h2>
                        </div>
                    </div>
                    <button type="button" x-on:click="safetyOpen = false" class="rounded-lg p-2 text-muted transition hover:bg-surface-2 hover:text-txt" aria-label="{{ __('Close safety guide') }}">
                        <x-lucide-x class="size-5" aria-hidden="true" />
                    </button>
                </header>
                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    <p class="text-sm leading-relaxed text-muted">{{ __($help['safety_description']) }}</p>
                    <section aria-labelledby="gift-card-help-safety-checklist-title">
                        <h3 id="gift-card-help-safety-checklist-title" class="text-sm font-extrabold text-txt">{{ __($safetyNotice['checklist_title']) }}</h3>
                        <ul class="mt-3 space-y-2">
                            @foreach (config('giftcards.safety') as $tip)
                                <li class="flex items-start gap-3 rounded-xl border border-line bg-surface-2/70 p-3.5">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary" aria-hidden="true">
                                        <x-lucide-check class="size-4" />
                                    </span>
                                    <span class="pt-0.5 text-xs leading-relaxed text-muted">{{ __($tip, ['site_name' => $siteName]) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    <x-ui.alert variant="warning" icon="circle-alert">
                        {{ __($help['safety_disclaimer'], ['site_name' => $siteName]) }}
                    </x-ui.alert>
                </div>
                <footer class="border-t border-line bg-surface-2 p-4">
                    <button type="button" x-on:click="safetyOpen = false" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover sm:w-auto sm:min-w-32">
                        {{ __('Got it') }}
                    </button>
                </footer>
            </section>
        </div>
    </div>
</x-dynamic-component>
