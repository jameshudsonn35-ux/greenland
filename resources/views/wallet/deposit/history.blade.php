<x-layouts::app :title="__('Deposit history')">
    <div class="space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-txt">{{ __('Deposit history') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Every attempt to add funds, with its current status.') }}</p>
            </div>
            <a href="{{ route('wallet.deposit.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">
                <x-lucide-arrow-down-left class="size-4" /> {{ __('Add funds') }}
            </a>
        </header>

        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filter deposits') }}">
            @foreach (['all' => __('All'), 'completed' => __('Completed'), 'pending' => __('Pending'), 'failed' => __('Failed')] as $value => $label)
                <a href="{{ route('wallet.deposit.history', ['status' => $value]) }}" aria-current="{{ $filter === $value ? 'page' : 'false' }}"
                    @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-primary', 'border-primary bg-primary-soft text-primary' => $filter === $value, 'border-line text-muted hover:text-txt' => $filter !== $value])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($deposits->isNotEmpty())
            <ul class="grid gap-2 sm:gap-2.5">
                @foreach ($deposits as $d)
                    <li>
                        <a href="{{ route('wallet.deposit.show', ['deposit' => $d->uuid]) }}" class="group flex min-w-0 items-center gap-3 rounded-2xl border border-line bg-surface px-3.5 py-3.5 shadow-soft transition duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:bg-primary/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:gap-4 sm:px-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary ring-1 ring-inset ring-primary/15 transition-transform group-hover:scale-105 sm:size-12" aria-hidden="true">
                                <x-lucide-arrow-down-left class="size-5 sm:size-[22px]" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-extrabold tabular-nums tracking-tight text-txt sm:text-base">{{ \App\Support\Deposits\DepositPresenter::walletCredit($d) }}</span>
                                <span class="mt-0.5 block truncate text-[11px] font-medium text-muted">{{ __('Paid') }} {{ \App\Support\Deposits\DepositPresenter::money($d->requested_amount, (string) $d->currency_code) }}</span>
                                <span class="mt-1 flex min-w-0 flex-wrap items-center gap-x-1.5 text-[10px] font-medium text-muted">
                                    <span class="max-w-28 truncate">{{ $d->paymentGateway?->name }}</span>
                                    <span class="size-1 shrink-0 rounded-full bg-muted/50" aria-hidden="true"></span>
                                    <time datetime="{{ $d->created_at->toIso8601String() }}">{{ $d->created_at->translatedFormat('j M Y, H:i') }}</time>
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                                <x-deposit.status-badge :status="$d->status" />
                                <x-lucide-chevron-right class="hidden size-4 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-primary sm:block" aria-hidden="true" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <x-ui.empty-state icon="clock" :title="__('No deposits here')" :text="__('Deposits you start will appear here.')">
                <x-slot:action>
                    <a href="{{ route('wallet.deposit.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">{{ __('Add funds') }}</a>
                </x-slot:action>
            </x-ui.empty-state>
        @endif

        @if ($deposits->hasPages())
            <div class="flex items-center justify-between gap-3 pt-2">
                @if ($deposits->onFirstPage())
                    <span class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-muted opacity-50">{{ __('Previous') }}</span>
                @else
                    <a href="{{ $deposits->previousPageUrl() }}" class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-txt hover:border-primary/50">{{ __('Previous') }}</a>
                @endif
                @if ($deposits->hasMorePages())
                    <a href="{{ $deposits->nextPageUrl() }}" class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-txt hover:border-primary/50">{{ __('Next') }}</a>
                @else
                    <span class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-muted opacity-50">{{ __('Next') }}</span>
                @endif
            </div>
        @endif
    </div>
</x-layouts::app>