<div class="flex flex-col gap-5" x-data>
    <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft sm:flex sm:items-end sm:justify-between sm:gap-6 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
            <div class="absolute inset-24 rounded-full border border-white/10"></div>
        </div>

        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                <flux:icon.device-phone-mobile variant="outline" class="size-4" />
                {{ __('Mobile top-ups') }}
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ __($copy['title']) }}</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __($copy['intro']) }}</p>
        </div>

        <button
            type="button"
            x-on:click="$refs.howItWorks.showModal()"
            aria-haspopup="dialog"
            aria-controls="topups-how-it-works"
            class="relative mt-5 inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:mt-0"
        >
            <flux:icon.information-circle variant="outline" class="size-4" />
            {{ __('How it works') }}
        </button>
    </header>

    <dialog
        id="topups-how-it-works"
        x-ref="howItWorks"
        wire:ignore.self
        x-on:click="if ($event.target === $refs.howItWorks) $refs.howItWorks.close()"
        aria-labelledby="topups-how-title"
        class="m-auto max-h-[90dvh] w-[min(94vw,42rem)] overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/55 backdrop:backdrop-blur-sm"
    >
        <div class="flex max-h-[90dvh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 id="topups-how-title" class="text-lg font-extrabold tracking-tight">{{ __($copy['how_it_works_title']) }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __($copy['how_it_works_description']) }}</p>
                </div>
                <button type="button" x-on:click="$refs.howItWorks.close()" aria-label="{{ __('Close') }}" class="grid size-10 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt">
                    <flux:icon.x-mark variant="outline" class="size-5" />
                </button>
            </div>

            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto p-5 sm:p-6">
                <ol class="flex flex-col gap-3">
                    @foreach ($copy['steps'] as $step)
                        <li wire:key="topup-step-{{ $loop->index }}" class="flex gap-3 rounded-2xl border border-line bg-surface-2/60 p-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="text-sm font-extrabold">{{ __($step['title']) }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($step['description']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <x-ui.alert variant="warning">
                    {{ __($copy['safety_note']) }}
                </x-ui.alert>
            </div>
        </div>
    </dialog>

    @unless ($this->checkoutEnabled)
        <x-ui.alert variant="warning" :title="__($copy['unavailable_title'])">
            {{ __($copy['unavailable_message']) }}
        </x-ui.alert>
    @endunless

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)] lg:items-start">
        <section class="rounded-3xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="topup-start-title">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                    <flux:icon.device-phone-mobile variant="outline" class="size-5" />
                </span>
                <div>
                    <h2 id="topup-start-title" class="text-base font-extrabold tracking-tight">{{ __('Send airtime or data') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-muted">{{ __($copy['send_description']) }}</p>
                </div>
            </div>

            @if ($countries !== [])
                <div class="mt-5 grid gap-2 sm:grid-cols-2">
                    @foreach ($countries as $country)
                        <div wire:key="topup-country-{{ $country['iso2'] }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface-2/60 p-3.5">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface text-2xl" aria-hidden="true">{{ $country['flag'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold">{{ $country['name'] }}</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ $country['dial'] }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-2xl border border-dashed border-line bg-surface-2/50 px-5 py-8 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface text-muted">
                        <flux:icon.globe-alt variant="outline" class="size-6" />
                    </span>
                    <h3 class="mt-3 text-sm font-extrabold">{{ __('Verified mobile networks will appear here') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-md text-xs italic leading-relaxed text-muted">
                        {{ __($copy['coverage_empty_description']) }}
                    </p>
                </div>
            @endif
        </section>

        <aside class="flex flex-col gap-4">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft" aria-labelledby="topup-safety-title">
                <h2 id="topup-safety-title" class="flex items-center gap-2 text-sm font-extrabold">
                    <flux:icon.shield-check variant="outline" class="size-5 text-primary" />
                    {{ __('Before you top up') }}
                </h2>
                <p class="mt-3 text-sm italic leading-relaxed text-muted">{{ __($copy['safety_note']) }}</p>
                <div class="mt-4">
                    <x-ui.alert variant="info" icon="lock-keyhole">
                        {{ __($copy['privacy_note']) }}
                    </x-ui.alert>
                </div>
            </section>
        </aside>
    </div>

    <section class="flex flex-col gap-4" aria-labelledby="topup-orders-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="topup-orders-title" class="text-base font-extrabold tracking-tight">{{ __('Your top-ups') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __($copy['orders_description']) }}</p>
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-3xl border border-line bg-surface px-5 py-10 text-center shadow-soft">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-surface-2 text-muted">
                    <flux:icon.device-phone-mobile variant="outline" class="size-7" />
                </span>
                <h3 class="mt-4 text-sm font-extrabold">{{ __('No top-ups yet') }}</h3>
                <p class="mt-1.5 text-xs italic text-muted">{{ __($copy['orders_empty_description']) }}</p>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($orders as $order)
                    <article wire:key="topup-order-{{ $order['reference'] }}" class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
                        <header class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary">
                                <flux:icon.device-phone-mobile variant="outline" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-extrabold">{{ $order['operator'] }} <span class="font-semibold text-muted">· {{ $order['type'] }}</span></p>
                                <p class="mt-0.5 truncate font-mono text-[11px] text-muted">{{ $order['reference'] }} · {{ $order['recipient'] }}</p>
                            </div>
                            <span @class([
                                'shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-extrabold',
                                $order['status']['classes'],
                            ])>{{ $order['status']['label'] }}</span>
                        </header>

                        <dl class="flex items-center justify-between gap-3 border-t border-line pt-3 text-xs">
                            <div>
                                <dt class="text-muted">{{ __('They received') }}</dt>
                                <dd class="mt-0.5 font-bold text-txt">{{ $order['received'] }}</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-muted">{{ __('You paid') }}</dt>
                                <dd class="mt-0.5 font-extrabold tabular-nums text-txt">{{ $order['paid'] }}</dd>
                            </div>
                        </dl>
                        <p class="text-[11px] text-muted">{{ $order['created'] }}</p>
                    </article>
                @endforeach
            </div>

            @if ($orders->hasPages())
                <div>{{ $orders->links() }}</div>
            @endif
        @endif
    </section>
</div>
