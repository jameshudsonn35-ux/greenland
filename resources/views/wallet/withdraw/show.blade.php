@php
    $businessWorkspace = $businessWorkspace ?? false;
    $reference = \App\Support\Withdrawals\WithdrawalPresenter::ref((string) $w->uuid);
@endphp

<x-layouts::app :title="$businessWorkspace ? __('Business payout :ref', ['ref' => $reference]) : __('Withdrawal :ref', ['ref' => $reference])">
    @php
        $status = (string) $w->status;
        $tone = \App\Support\Withdrawals\WithdrawalPresenter::tone($status);
        $currency = (string) $w->currency_code;
    @endphp

    <div class="mx-auto w-full space-y-5">
        <a href="{{ $businessWorkspace ? route('seller.payouts.history') : route('wallet.withdraw.history') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-muted hover:text-txt">
            <x-lucide-arrow-left class="size-4" /> {{ $businessWorkspace ? __('Payout history') : __('All withdrawals') }}
        </a>

        <section class="rounded-3xl border border-line bg-surface p-6 text-center shadow-soft" aria-live="polite">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl {{ \App\Support\Withdrawals\WithdrawalPresenter::toneClass($tone) }}" aria-hidden="true">
                <x-dynamic-component :component="'lucide-'.\App\Support\Withdrawals\WithdrawalPresenter::icon($status)" class="size-7" />
            </span>
            <div class="mt-4"><x-withdraw.status-badge :status="$status" /></div>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-txt tabular-nums">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($w->requested_amount, $currency) }}</h1>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">{{ \App\Support\Withdrawals\WithdrawalPresenter::message($status) }}</p>

            @if ($steps)
                <ol class="mx-auto mt-6 flex max-w-md items-start justify-between gap-1" aria-label="{{ __('Progress') }}">
                    @foreach ($steps as $s)
                        <li class="flex min-w-0 flex-1 flex-col items-center gap-1.5 text-center" @if ($s['state'] === 'current') aria-current="step" @endif>
                            <span @class([
                                'grid size-7 place-items-center rounded-full text-[11px] font-extrabold',
                                'bg-primary text-white' => $s['state'] === 'done',
                                'border-2 border-primary bg-primary-soft text-primary' => $s['state'] === 'current',
                                'border border-line bg-surface text-muted' => $s['state'] === 'todo',
                            ])>
                                @if ($s['state'] === 'done') <x-lucide-check class="size-3.5" /> @else {{ $loop->iteration }} @endif
                            </span>
                            <span @class(['text-[10px] font-semibold leading-tight', 'text-txt' => $s['state'] !== 'todo', 'text-muted' => $s['state'] === 'todo'])>{{ $s['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                @if ($canCancel)
                    <form method="POST" action="{{ $businessWorkspace ? route('seller.payouts.cancel', ['withdrawal' => $w->uuid]) : route('wallet.withdraw.cancel', ['withdrawal' => $w->uuid]) }}"
                        x-data x-on:submit="if (! confirm(@js(__('Cancel this withdrawal? The money returns to your wallet.')))) { $event.preventDefault(); }">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-line px-5 py-2.5 text-sm font-bold text-txt transition hover:border-red-500/50 focus-visible:outline-2 focus-visible:outline-primary">
                            <x-lucide-x class="size-4" /> {{ __('Cancel withdrawal') }}
                        </button>
                    </form>
                @endif
                @if (in_array($status, ['rejected', 'failed', 'canceled', 'reversed'], true))
                    <a href="{{ $businessWorkspace ? route('seller.payouts.index') : route('wallet.withdraw.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white hover:opacity-90">{{ __('Try again') }}</a>
                @endif
                @if ($walletUrl)
                    <a href="{{ $walletUrl }}" class="inline-flex items-center gap-2 rounded-xl border border-line px-5 py-2.5 text-sm font-bold text-txt hover:border-primary/50">{{ __('Back to wallet') }}</a>
                @endif
            </div>
        </section>

        <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
            <h2 class="mb-3 text-sm font-extrabold text-txt">{{ __('Details') }}</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Withdrawn from wallet') }}</dt><dd class="font-semibold tabular-nums text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($w->requested_amount, $currency) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Withdrawal fee') }}</dt><dd class="font-semibold tabular-nums text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($w->fee_amount, $currency) }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-line pt-2.5"><dt class="font-bold text-txt">{{ __('You receive') }}</dt><dd class="font-extrabold tabular-nums text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::money($w->net_amount, $currency) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Paid to') }}</dt><dd class="text-right font-semibold text-txt">{{ $snapshot['masked_display'] ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Account holder') }}</dt><dd class="text-right text-txt">{{ $snapshot['account_holder_name'] ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Reference') }}</dt><dd class="font-mono text-xs text-txt">{{ \App\Support\Withdrawals\WithdrawalPresenter::ref((string) $w->uuid) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Requested') }}</dt><dd class="text-txt">{{ \Illuminate\Support\Carbon::parse($w->created_at)->translatedFormat('j M Y, H:i') }}</dd></div>
                @if ($w->paid_at)
                    <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Paid') }}</dt><dd class="text-txt">{{ \Illuminate\Support\Carbon::parse($w->paid_at)->translatedFormat('j M Y, H:i') }}</dd></div>
                @endif
            </dl>
        </section>

        <p class="text-center text-[11px] leading-relaxed text-muted">{{ __('Keep the reference above if you need to contact support.') }}</p>
    </div>
</x-layouts::app>