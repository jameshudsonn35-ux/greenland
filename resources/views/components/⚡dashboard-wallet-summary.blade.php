<?php

use App\Models\User;
use App\Services\Wallet\WalletSummaryBuilder;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $workspace = 'personal';

    public function mount(): void
    {
        abort_unless(auth()->user() instanceof User, 401);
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
    $business = $summary['workspace'] === 'business';

    $actions = $business
        ? [
            ['label' => __('Withdraw'), 'url' => saferoute('seller.payouts.index'), 'primary' => true],
            ['label' => __('Earnings'), 'url' => saferoute('seller.wallet'), 'primary' => false],
        ]
        : [
            ['label' => __('Add funds'), 'url' => saferoute('wallet.deposit.index'), 'primary' => true],
            ['label' => __('Withdraw'), 'url' => saferoute('wallet.withdraw.index'), 'primary' => false],
        ];

    $historyUrl = $business ? saferoute('seller.wallet') : saferoute('wallet.index');
@endphp

<section
    wire:poll.60s.visible
    x-data="{
        hidden: false,
        key: 'gl.wallet.balance-hidden',
        init() {
            try { this.hidden = localStorage.getItem(this.key) === '1'; } catch (e) {}
        },
        toggle() {
            this.hidden = ! this.hidden;
            try { localStorage.setItem(this.key, this.hidden ? '1' : '0'); } catch (e) {}
        },
    }"
    class="relative flex h-full flex-col overflow-hidden rounded-2xl bg-primary-deep bg-brand-dark p-5 text-white shadow-lift sm:p-6"
    aria-label="{{ __('Wallet summary') }}"
>
    <div class="pointer-events-none absolute -right-14 -top-16 size-48 rounded-full border border-white/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-4 -top-6 size-28 rounded-full border border-white/10" aria-hidden="true"></div>

    <div class="relative flex flex-1 flex-col">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/15 ring-1 ring-white/20">
                    <x-lucide-wallet class="size-[18px]" aria-hidden="true" />
                </span>
                <p class="truncate text-[11px] font-extrabold uppercase tracking-[0.12em] text-white/80">
                    {{ $business ? __('Available earnings') : __('Available balance') }}
                </p>
            </div>

            <button
                type="button"
                x-on:click="toggle()"
                x-bind:aria-pressed="hidden"
                x-bind:aria-label="hidden ? @js(__('Show balance')) : @js(__('Hide balance'))"
                class="grid size-9 shrink-0 place-items-center rounded-xl text-white/80 transition hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
            >
                <span x-show="! hidden"><x-lucide-eye class="size-[18px]" aria-hidden="true" /></span>
                <span x-show="hidden" x-cloak><x-lucide-eye-off class="size-[18px]" aria-hidden="true" /></span>
            </button>
        </div>

        <p class="mt-5 text-3xl font-extrabold leading-none tracking-tight tabular-nums [overflow-wrap:anywhere] sm:text-4xl" aria-live="polite">
            <span x-show="! hidden">{{ $summary['available'] }}</span>
            <span x-show="hidden" x-cloak aria-hidden="true">••••••</span>
        </p>

        @if ($summary['has_details'])
            <div class="mt-5 space-y-2.5 rounded-xl bg-white/10 p-3.5 text-xs ring-1 ring-white/15">
                @if ($summary['held_positive'])
                    <div class="flex items-center justify-between gap-2 text-white/80">
                        <span class="inline-flex items-center gap-1.5">
                            <x-lucide-lock-keyhole class="size-3.5" aria-hidden="true" />
                            {{ __('On hold') }}
                        </span>
                        <span class="font-bold tabular-nums text-white" x-bind:class="hidden && 'select-none blur-md'">{{ $summary['held'] }}</span>
                    </div>
                @endif

                @if ($summary['pending_positive'])
                    <div class="flex items-center justify-between gap-2 text-white/80">
                        <span>{{ $business ? __('Pending earnings') : __('Pending funds') }}</span>
                        <span class="font-bold tabular-nums text-white" x-bind:class="hidden && 'select-none blur-md'">{{ $summary['pending'] }}</span>
                    </div>
                @endif

                @foreach ($summary['other_wallets'] as $wallet)
                    <div class="flex items-center justify-between gap-2 text-white/80" wire:key="other-wallet-{{ $wallet['currency'] }}">
                        <span>{{ $wallet['symbol'] }} {{ __('wallet') }}</span>
                        <span class="font-bold tabular-nums text-white" x-bind:class="hidden && 'select-none blur-md'">{{ $wallet['available'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-auto pt-5">
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($actions as $action)
                    @if ($action['url'] !== '#')
                        <a
                            href="{{ $action['url'] }}"
                            wire:navigate
                            @class([
                                'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70 sm:text-sm',
                                'bg-white text-primary-deep hover:bg-white/90' => $action['primary'],
                                'bg-white/10 text-white ring-1 ring-white/25 hover:bg-white/20' => ! $action['primary'],
                            ])
                        >
                            @if ($action['primary'])
                                <x-lucide-plus class="size-4" aria-hidden="true" />
                            @else
                                <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                            @endif
                            {{ $action['label'] }}
                        </a>
                    @else
                        <span
                            aria-disabled="true"
                            title="{{ __('This wallet action is not available yet.') }}"
                            class="inline-flex min-h-11 cursor-not-allowed items-center justify-center rounded-xl bg-white/10 px-3 text-xs font-extrabold text-white/50 sm:text-sm"
                        >{{ $action['label'] }}</span>
                    @endif
                @endforeach
            </div> 
        </div>
    </div>
</section>