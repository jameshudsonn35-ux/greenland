<?php

use App\Models\User;
use App\Services\Wallet\WalletSummaryBuilder;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $workspace = 'personal';

    public function mount(string $workspace = 'personal'): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        $this->workspace = $workspace === 'business' && $user->is_seller
            ? 'business'
            : 'personal';
    }

    #[Computed]
    public function summary(): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return app(WalletSummaryBuilder::class)->build($user, $this->workspace);
    }
};

?>
@php
    $summary = $this->summary;
    $actions = $summary['workspace'] === 'business'
        ? [
            ['label' => __('Request payout'), 'url' => saferoute('seller.payouts.index'), 'primary' => true],
            ['label' => __('View earnings'), 'url' => saferoute('seller.wallet'), 'primary' => false],
        ]
        : [
            ['label' => __('+ Deposit'), 'url' => saferoute('wallet.deposit.index'), 'primary' => true],
            ['label' => __('Withdraw'), 'url' => saferoute('wallet.withdraw.index'), 'primary' => false],
        ];
@endphp

<section wire:poll.60s class="rounded-2xl border border-white/10 bg-slate-950 p-3.5 text-white shadow-soft" aria-label="{{ __('Wallet summary') }}">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="text-[9px] font-extrabold uppercase tracking-[0.14em] text-emerald-200/75">
                {{ $summary['workspace'] === 'business' ? __('Available earnings') : __('Wallet balance') }}
            </p>
            <p class="mt-2 text-[1.35rem] font-extrabold leading-none tracking-tight tabular-nums" aria-live="polite">{{ $summary['available'] }}</p>
        </div>
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/10 text-emerald-300">
            <x-lucide-wallet class="size-[17px]" aria-hidden="true" />
        </span>
    </div>

    @if ($summary['has_details'])
        <div class="mt-3 space-y-1.5 border-t border-white/10 pt-2.5 text-[10px]">
            @if ($summary['held_positive'])
                <div class="flex items-center justify-between gap-2 text-white/65">
                    <span>{{ __('On hold') }}</span>
                    <span class="font-bold tabular-nums text-white/90">{{ $summary['held'] }}</span>
                </div>
            @endif
            @if ($summary['pending_positive'])
                <div class="flex items-center justify-between gap-2 text-white/65">
                    <span>{{ $summary['workspace'] === 'business' ? __('Pending earnings') : __('Pending funds') }}</span>
                    <span class="font-bold tabular-nums text-white/90">{{ $summary['pending'] }}</span>
                </div>
            @endif
            @foreach ($summary['other_wallets'] as $wallet)
                <div class="flex items-center justify-between gap-2 text-white/65" wire:key="other-wallet-{{ $wallet['currency'] }}">
                    <span>{{ $wallet['symbol'] }} {{ __('wallet') }}</span>
                    <span class="font-bold tabular-nums text-white/90">{{ $wallet['available'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-3 grid grid-cols-2 gap-1.5">
        @foreach ($actions as $action)
            @if ($action['url'] !== '#')
                <a href="{{ $action['url'] }}" wire:navigate class="inline-flex min-h-8 items-center justify-center rounded-lg px-2 text-[10px] font-extrabold transition {{ $action['primary'] ? 'bg-primary text-white hover:bg-primary-hover' : 'bg-white/10 text-white/75 hover:bg-white/15 hover:text-white' }}">
                    {{ $action['label'] }}
                </a>
            @else
                <span aria-disabled="true" title="{{ __('This wallet action is not available yet.') }}" class="inline-flex min-h-8 cursor-not-allowed items-center justify-center rounded-lg bg-white/5 px-2 text-[10px] font-extrabold text-white/35">
                    {{ $action['label'] }}
                </span>
            @endif
        @endforeach
    </div>
</section>
