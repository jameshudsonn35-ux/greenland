@php
    $currencies = $overview->currencies;
    $targets = 'tab,period,currency,switchTab,switchCurrency,gotoPage,nextPage,previousPage,setPage';
    $businessWorkspace = $businessWorkspace ?? false;
@endphp

<div class="space-y-6" @if ($overview->inProgress !== []) wire:poll.30s.visible @endif>

    @if ($overview->isDemo)
        <x-ui.alert variant="warning" :title="__('Demo data.')">
            {{ __('Every balance and transaction on this page is a sample figure for design review.') }}
        </x-ui.alert>
    @endif

    {{-- ───────── Header ───────── --}}
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $businessWorkspace ? __('Business wallet') : __('Wallet') }}</h1>
        <p class="mt-1 text-sm leading-relaxed text-muted">
            {{ $businessWorkspace ? __('Track earnings released from your business orders, pending holds, and wallet activity.') : __('Your balance, deposits, withdrawals and every movement of funds.') }}
        </p>
    </div>

    {{-- ───────── Balance ───────── --}}
    <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-primary-deep via-primary to-primary-hover text-white shadow-soft" aria-label="{{ __('Balance') }}">
        <div class="pointer-events-none absolute -right-24 -top-28 size-80 rounded-full border border-white/10" aria-hidden="true">
            <div class="absolute inset-8 rounded-full border border-white/10"></div>
            <div class="absolute inset-16 rounded-full border border-white/10"></div>
        </div>

        <div class="relative p-5 sm:p-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <div class="mb-3 flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-white/75">
                        <span class="grid size-7 place-items-center rounded-lg border border-white/15 bg-white/10 text-white"><flux:icon.wallet class="size-4" /></span>
                        {{ __('Available balance') }}
                    </div>

                    <div class="text-3xl font-extrabold leading-none tracking-tight text-white tabular-nums [overflow-wrap:anywhere] sm:text-5xl">{{ $overview->available->format() }}</div>

                    @if ($overview->estimate)
                        <div class="mt-2 text-xs tabular-nums text-white/70">
                            ≈ {{ $overview->estimate->format() }}
                            @if ($overview->estimateNote)<span>· {{ $overview->estimateNote }}</span>@endif
                        </div>
                    @endif

                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 text-xs sm:flex sm:flex-wrap sm:gap-x-8">
                        <div>
                            <dt class="flex items-center gap-1.5 text-white/70"><flux:icon.lock-closed class="size-3.5" />{{ __('Held for pending orders') }}</dt>
                            <dd class="mt-0.5 font-bold text-white tabular-nums">{{ $overview->held->format() }}</dd>
                        </div>
                        @if ($overview->showPending || $overview->pending->isPositive())
                            <div>
                                <dt class="flex items-center gap-1.5 text-white/70"><flux:icon.clock class="size-3.5" />{{ __('Pending earnings') }}</dt>
                                <dd class="mt-0.5 font-bold text-white tabular-nums">{{ $overview->pending->format() }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($overview->pending->isPositive())
                        <p class="mt-3 max-w-md text-[11px] leading-relaxed text-white/70">{{ __('Sale proceeds become withdrawable :days days after delivery is confirmed.', ['days' => $overview->settlementDays]) }}</p>
                    @endif
                </div>

                <div class="w-full shrink-0 lg:w-auto">
                    <div @class([
                        'grid gap-2.5 lg:flex',
                        'grid-cols-2' => ! $businessWorkspace,
                        'grid-cols-1' => $businessWorkspace,
                    ])>
                        @if (! $businessWorkspace)
                            @if ($links['deposit'] && $overview->canDeposit)
                                <a href="{{ $links['deposit'] }}" wire:navigate class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70 lg:w-auto">
                                    <flux:icon.arrow-down-left class="size-4" />
                                    {{ __('Deposit') }}
                                </a>
                            @else
                                <button type="button" disabled class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-white/10 px-4 text-xs font-extrabold text-white/50">
                                    <flux:icon.arrow-down-left class="size-4" />
                                    {{ __('Deposit') }}
                                </button>
                            @endif
                        @endif

                        @if ($links['withdraw'] && $overview->canWithdraw)
                            <a href="{{ $links['withdraw'] }}" wire:navigate class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-extrabold text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70 lg:w-auto">
                                <flux:icon.arrow-up-right class="size-4" />
                                {{ $businessWorkspace ? __('Withdraw earnings') : __('Withdraw') }}
                            </a>
                        @else
                            <button type="button" disabled class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-4 text-xs font-extrabold text-white/45">
                                <flux:icon.arrow-up-right class="size-4" />
                                {{ $businessWorkspace ? __('Withdraw earnings') : __('Withdraw') }}
                            </button>
                        @endif
                    </div>

                    @if ($overview->withdrawNote)
                        <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-snug text-white/75 lg:max-w-[18rem]">
                            <flux:icon.information-circle class="mt-px size-3.5 shrink-0" />{{ $overview->withdrawNote }}
                        </p>
                    @endif
                </div>
            </div>

            @if (count($currencies) > 1)
                <div class="mt-6 border-t border-white/15 pt-4">
                    <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-white/70">{{ __('Wallet currency') }}</p>
                    <div
                        x-init="$nextTick(() => { const activeCurrency = $el.querySelector('[aria-pressed=true]'); if (activeCurrency) { const container = $el.getBoundingClientRect(); const active = activeCurrency.getBoundingClientRect(); $el.scrollLeft += active.left - container.left - ($el.clientWidth - activeCurrency.offsetWidth) / 2; } })"
                        class="max-w-full overflow-x-auto overscroll-x-contain pb-2 [scrollbar-width:thin]"
                        role="group"
                        aria-label="{{ __('Wallet currency') }}"
                        tabindex="0"
                    >
                        <div class="inline-flex min-w-max items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 p-1">
                            @foreach ($currencies as $code)
                                <button
                                    type="button"
                                    wire:key="cur-{{ $code }}"
                                    wire:click="switchCurrency('{{ $code }}')"
                                    aria-pressed="{{ $overview->activeCurrency === $code ? 'true' : 'false' }}"
                                    @class([
                                        'shrink-0 rounded-lg px-3.5 py-2 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70',
                                        'bg-white text-primary-deep shadow-sm' => $overview->activeCurrency === $code,
                                        'text-white/80 hover:bg-white/10 hover:text-white' => $overview->activeCurrency !== $code,
                                    ])
                                >{{ $code }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ───────── In progress ───────── --}}
    @if ($overview->inProgress !== [])
        <section aria-label="{{ __('In progress') }}">
            <h2 class="mb-3 text-sm font-extrabold">{{ __('In progress') }}</h2>
            <div class="space-y-2">
                @foreach ($overview->inProgress as $item)
                    <div wire:key="ip-{{ $item->id }}" class="flex items-center gap-3 rounded-2xl border border-dashed border-warning/50 bg-warning-soft/40 p-3.5 sm:p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink"><flux:icon :name="$item->kind->icon()" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-sm font-semibold">{{ $item->title }}</span>
                                <span class="rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-semibold text-warning-ink">{{ $item->status() }}</span>
                            </div>
                            <div class="mt-0.5 truncate text-[11px] text-muted">{{ $item->note }} · #{{ $item->ref }} · {{ $item->at->diffForHumans() }}</div>
                        </div>
                        <div class="shrink-0 text-sm font-extrabold tabular-nums">{{ $item->amount->format() }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───────── Totals ───────── --}}
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('Totals') }}">
        <x-wallet.stat :label="__('Total deposited')" :value="$overview->stats->deposited->format()" icon="arrow-down-left" tone="primary" />
        <x-wallet.stat :label="__('Total withdrawn')" :value="$overview->stats->withdrawn->format()" icon="arrow-up-right" tone="info" />
        <x-wallet.stat :label="__('Total spent')" :value="$overview->stats->spent->format()" icon="shopping-bag" tone="danger" />
        <x-wallet.stat :label="__('Total earned')" :value="$overview->stats->earned->format()" icon="banknotes" tone="violet" />
    </section>

    {{-- ───────── History ───────── --}}
    <section aria-label="{{ $businessWorkspace ? __('Wallet activity') : __('Transaction history') }}">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight">{{ $businessWorkspace ? __('Wallet activity') : __('Transaction history') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Recorded in our ledger. It cannot be edited.') }}</p>
            </div>

            <flux:select wire:model.live="period" size="sm" class="!w-40" aria-label="{{ __('Period') }}">
                @foreach ($periods as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="no-scrollbar -mx-1 mb-4 overflow-x-auto px-1">
            <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Transaction type') }}">
                @foreach ($tabs as $option)
                    <button
                        type="button"
                        wire:key="tab-{{ $option->value }}"
                        wire:click="switchTab('{{ $option->value }}')"
                        aria-pressed="{{ $activeTab === $option ? 'true' : 'false' }}"
                        @class([
                            'whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-bold transition',
                            'bg-surface text-txt shadow-sm' => $activeTab === $option,
                            'text-muted hover:text-txt' => $activeTab !== $option,
                        ])
                    >{{ $option->label() }}</button>
                @endforeach
            </div>
        </div>

        {{-- Loading skeleton --}}
        <div wire:loading.delay.short wire:target="{{ $targets }}" class="w-full space-y-2.5" aria-hidden="true">
            @for ($i = 0; $i < 5; $i++)
                <div class="flex items-center gap-4 rounded-2xl border border-line bg-surface p-4">
                    <div class="skeleton size-11 rounded-xl"></div>
                    <div class="flex-1 space-y-2">
                        <div class="skeleton h-3 w-1/3 rounded"></div>
                        <div class="skeleton h-2.5 w-1/2 rounded"></div>
                    </div>
                    <div class="skeleton h-4 w-20 rounded"></div>
                </div>
            @endfor
        </div>

        <div wire:loading.remove.delay.short wire:target="{{ $targets }}">
            @if (! $overview->hasTransactions)
                <x-ui.empty-state
                    icon="wallet"
                    :title="$businessWorkspace ? __('No wallet activity yet') : __('No transactions yet')"
                    :text="$businessWorkspace
                        ? __('Sales earnings and other wallet movements will appear here as your account is used.')
                        : __('Add funds to start buying from the marketplace. Everything you do with your wallet will appear here.')"
                >
                    <x-slot:action>
                        @if ($businessWorkspace)
                            <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                                {{ __('Manage listings') }}
                            </a>
                        @else
                            @if ($links['deposit'])
                                <flux:button variant="primary" icon="plus" :href="$links['deposit']" wire:navigate>{{ __('Deposit') }}</flux:button>
                            @endif
                            @if ($links['browse'])
                                <flux:button icon="squares-2x2" :href="$links['browse']" wire:navigate>{{ __('Browse marketplace') }}</flux:button>
                            @endif
                        @endif
                    </x-slot:action>
                </x-ui.empty-state>
            @elseif ($transactions->isEmpty())
                <x-ui.empty-state
                    icon="magnifying-glass"
                    :title="__('Nothing matches this filter')"
                    :text="__('Try another tab or a longer period.')"
                    compact
                >
                    <x-slot:action>
                        <button type="button" wire:click="switchTab('all')" class="inline-flex min-h-9 items-center justify-center rounded-xl border border-line px-3 text-xs font-extrabold text-txt transition hover:bg-surface-2">
                            {{ __('Show everything') }}
                        </button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <div class="space-y-2.5">
                    @foreach ($transactions as $row)
                        <x-wallet.transaction-row :row="$row" wire:key="tx-{{ $row->id }}" />
                    @endforeach
                </div>

                @if ($transactions->hasPages())
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-muted">
                            {{ __('Showing :from–:to of :total', ['from' => $transactions->firstItem(), 'to' => $transactions->lastItem(), 'total' => $transactions->total()]) }}
                        </p>
                        <div class="flex gap-2">
                            <flux:button size="sm" icon="chevron-left" wire:click="previousPage" :disabled="$transactions->onFirstPage()">{{ __('Previous') }}</flux:button>
                            <flux:button size="sm" icon:trailing="chevron-right" wire:click="nextPage" :disabled="! $transactions->hasMorePages()">{{ __('Next') }}</flux:button>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>
</div>