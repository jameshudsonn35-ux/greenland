@php($businessWorkspace = $businessWorkspace ?? false)

<x-layouts::app :title="$businessWorkspace ? __('Business payout history') : __('Withdrawal history')">
    <div class="mx-auto w-full space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-txt">{{ $businessWorkspace ? __('Business payout history') : __('Withdrawal history') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Every withdrawal request, with its current status.') }}</p>
            </div>
            <a href="{{ $businessWorkspace ? route('seller.payouts.index') : route('wallet.withdraw.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">
                <x-lucide-arrow-up-right class="size-4" /> {{ $businessWorkspace ? __('Request a payout') : __('Withdraw funds') }}
            </a>
        </header>

        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filter withdrawals') }}">
            @foreach (['all' => __('All'), 'completed' => __('Paid'), 'pending' => __('In progress'), 'failed' => __('Declined or canceled')] as $value => $label)
                <a href="{{ $businessWorkspace ? route('seller.payouts.history', ['status' => $value]) : route('wallet.withdraw.history', ['status' => $value]) }}" aria-current="{{ $filter === $value ? 'page' : 'false' }}"
                    @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-primary', 'border-primary bg-primary-soft text-primary' => $filter === $value, 'border-line text-muted hover:text-txt' => $filter !== $value])>{{ $label }}</a>
            @endforeach
        </nav>

        @forelse ($withdrawals as $w)
            @php($snap = \App\Support\Marketplace\JsonColumn::decode($w->destination_snapshot))
            <a href="{{ $businessWorkspace ? route('seller.payouts.show', ['withdrawal' => $w->uuid]) : route('wallet.withdraw.show', ['withdrawal' => $w->uuid]) }}"
                class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft transition hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-primary">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-base font-extrabold tabular-nums text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($w->requested_amount, (string) $w->currency_code) }}</span>
                    <span class="mt-0.5 block truncate text-[11px] text-muted">{{ $snap['masked_display'] ?? '—' }} · {{ \Illuminate\Support\Carbon::parse($w->created_at)->translatedFormat('j M Y, H:i') }}</span>
                    <span class="mt-0.5 block truncate font-mono text-[10px] text-muted">{{ \App\Support\Withdrawals\WithdrawalPresenter::ref((string) $w->uuid) }}</span>
                </span>
                <x-withdraw.status-badge :status="$w->status" />
            </a>
        @empty
            <x-ui.empty-state icon="clock" :title="__('No withdrawals here')" :text="__('Withdrawals you request will appear here.')">
                <x-slot:action>
                    <a href="{{ $businessWorkspace ? route('seller.payouts.index') : route('wallet.withdraw.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">{{ $businessWorkspace ? __('Request a payout') : __('Withdraw funds') }}</a>
                </x-slot:action>
            </x-ui.empty-state>
        @endforelse

        @if ($withdrawals->hasPages())
            <div class="flex items-center justify-between gap-3 pt-2">
                @if ($withdrawals->onFirstPage())
                    <span class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-muted opacity-50">{{ __('Previous') }}</span>
                @else
                    <a href="{{ $withdrawals->previousPageUrl() }}" class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-txt hover:border-primary/50">{{ __('Previous') }}</a>
                @endif
                @if ($withdrawals->hasMorePages())
                    <a href="{{ $withdrawals->nextPageUrl() }}" class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-txt hover:border-primary/50">{{ __('Next') }}</a>
                @else
                    <span class="rounded-xl border border-line px-4 py-2 text-sm font-semibold text-muted opacity-50">{{ __('Next') }}</span>
                @endif
            </div>
        @endif
    </div>
</x-layouts::app>