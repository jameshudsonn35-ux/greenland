@props(['status'])

@php
    $tone = \App\Support\Deposits\DepositPresenter::tone((string) $status);
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-bold', \App\Support\Deposits\DepositPresenter::toneClass($tone)]) }}>
    {{ \App\Support\Deposits\DepositPresenter::label((string) $status) }}
</span>