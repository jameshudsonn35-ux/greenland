@props(['status'])

<span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-bold', \App\Support\Withdrawals\WithdrawalPresenter::toneClass(\App\Support\Withdrawals\WithdrawalPresenter::tone((string) $status))]) }}>
    {{ \App\Support\Withdrawals\WithdrawalPresenter::label((string) $status) }}
</span>