@props([
    'plan',
    'price',
    'walletBalance' => '0',
])

@php
    $popular = (bool) $plan->is_popular;
    $planIcon = in_array($plan->icon, ['store', 'zap', 'shopping-bag'], true) ? $plan->icon : 'tag';
    $priceText = \App\Support\Marketplace\MoneyFormatter::format($price->amount, $price->currency_code);
    $balanceText = \App\Support\Marketplace\MoneyFormatter::format($walletBalance, $price->currency_code);
@endphp

<article wire:key="business-plan-{{ $price->getKey() }}"
         class="relative flex h-full flex-col rounded-3xl border bg-surface p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-soft sm:p-6 {{ $popular ? 'border-primary ring-2 ring-primary/15' : 'border-line' }}">
    @if ($popular)
        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-primary px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-primary-foreground">
            {{ __('Most popular') }}
        </span>
    @endif

    <div class="flex items-start gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
            <x-dynamic-component :component="'lucide-'.$planIcon" class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
            <h3 class="text-lg font-extrabold tracking-tight text-txt">{{ $plan->name }}</h3>
            <p class="mt-1 min-h-10 text-xs leading-relaxed text-muted">{{ $plan->description }}</p>
        </div>
    </div>

    <div class="my-5 border-y border-line py-4">
        <p class="flex items-baseline gap-1.5">
            <span class="text-3xl font-extrabold tracking-tight text-txt">{{ $priceText }}</span>
            <span class="text-xs font-semibold text-muted">/ {{ $price->billing_cycle === 'yearly' ? __('year') : __('month') }}</span>
        </p>
        <p class="mt-2 text-[11px] text-muted">{{ __('Wallet balance') }}: <span class="font-bold tabular-nums text-txt">{{ $balanceText }}</span></p>
        <p class="mt-3 rounded-xl bg-surface-2 px-3 py-2.5 text-xs font-semibold text-muted">
            <span class="font-extrabold text-txt">{{ number_format((float) $plan->commission_rate, 2) }}%</span>
            {{ __('seller commission on completed sales') }}
        </p>
    </div>

    <ul class="mb-6 flex-1 space-y-2.5">
        @foreach ($plan->features as $feature)
            @php
                $included = match ($feature->value_type) {
                    'boolean' => $feature->bool_value,
                    'limit' => true,
                    'text' => filled($feature->text_value),
                    default => false,
                };
                $value = match ($feature->value_type) {
                    'boolean' => $feature->bool_value ? __('Included') : __('Not included'),
                    'limit' => $feature->is_unlimited ? __('Unlimited') : number_format((int) $feature->limit_value),
                    'text' => (string) $feature->text_value,
                    default => '',
                };
            @endphp
            <li class="flex items-start gap-2.5 text-xs">
                <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full {{ $included ? 'bg-primary/10 text-primary' : 'bg-surface-2 text-muted' }}">
                    @if ($included)
                        <flux:icon.check class="size-3" />
                    @else
                        <flux:icon.minus class="size-3" />
                    @endif
                </span>
                <span class="min-w-0 flex-1 leading-relaxed text-muted">{{ $feature->label }}</span>
                <span class="shrink-0 text-right font-bold text-txt">{{ $value }}</span>
            </li>
        @endforeach
    </ul>

    <button type="button" wire:click="choosePrice({{ $price->getKey() }})" wire:loading.attr="disabled" wire:target="choosePrice"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 {{ $popular ? 'bg-primary text-primary-foreground hover:bg-primary-hover' : 'border border-line bg-surface text-txt hover:border-primary/40 hover:bg-surface-2' }}">
        {{ __('Choose :plan', ['plan' => $plan->name]) }}
        <flux:icon.arrow-right class="size-4" />
    </button>
</article>
