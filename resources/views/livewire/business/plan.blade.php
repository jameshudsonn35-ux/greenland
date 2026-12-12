<div class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
                <div class="absolute inset-24 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.building-storefront class="size-3.5" />
                    {{ __('Business workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Your seller plan') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('Review your subscription, included features, billing dates, and payment history.') }}
                </p>
            </div>
            <a href="{{ route('seller.dashboard') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <flux:icon.arrow-left class="size-4" />
                {{ __('Business home') }}
            </a>
        </div>
    </header>

    @php
        $billingCycleLabel = $subscription->billing_cycle === 'yearly' ? __('year') : __('month');
        $renewalTitle = $subscription->cancel_at_period_end
            ? __('Ending at period end')
            : ($subscription->auto_renew ? __('Auto-renewal on') : __('Auto-renewal off'));
    @endphp

    <section class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]" aria-label="{{ __('Subscription overview') }}">
        <article class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary/10 text-primary">
                        <flux:icon.credit-card class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Current subscription') }}</p>
                        <h2 class="mt-1 truncate text-xl font-extrabold tracking-tight text-txt">{{ $subscription->plan?->name ?? __('Seller plan') }}</h2>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold {{ $statusClasses }}">
                    <span class="size-1.5 rounded-full bg-current"></span>
                    {{ $statusLabel }}
                </span>
            </div>

            @if (filled($subscription->plan?->description))
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted">{{ $subscription->plan->description }}</p>
            @endif

            <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-y border-line py-5">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Plan price') }}</p>
                    <p class="mt-1 flex flex-wrap items-baseline gap-1.5">
                        <span class="text-3xl font-extrabold tracking-tight text-txt tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($subscription->amount, $subscription->currency_code) }}</span>
                        <span class="text-xs font-semibold text-muted">/ {{ $billingCycleLabel }}</span>
                    </p>
                </div>
                <p class="rounded-xl bg-surface-2 px-3.5 py-2.5 text-xs font-semibold text-muted">
                    <span class="font-extrabold text-txt">{{ number_format((float) $subscription->commission_rate_snapshot, 2) }}%</span>
                    {{ __('seller commission on completed sales') }}
                </p>
            </div>

            <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Billing interval') }}</dt>
                    <dd class="mt-1 text-sm font-bold text-txt">{{ $subscription->billing_cycle === 'yearly' ? __('Yearly') : __('Monthly') }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Current period started') }}</dt>
                    <dd class="mt-1 text-sm font-bold text-txt">
                        {{ $subscription->current_period_start?->format('M j, Y') ?? __('Not available') }}
                    </dd>
                </div>
            </dl>
        </article>

        <aside class="relative isolate overflow-hidden rounded-3xl border border-primary/20 bg-primary-soft/40 p-5 shadow-soft sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-12 size-40 rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative">
                <span class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground shadow-sm">
                    <flux:icon.clock class="size-5" />
                </span>
                <p class="mt-4 text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ __('Billing and renewal') }}</p>
                <h2 class="mt-1 text-lg font-extrabold tracking-tight text-txt">{{ $renewalTitle }}</h2>
                <p class="mt-2 text-xs leading-relaxed text-muted">{{ $billingSummary }}</p>

                <div class="mt-5 rounded-2xl border border-primary/10 bg-surface p-4">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $periodEndLabel }}</p>
                    <p class="mt-1 text-sm font-extrabold tabular-nums text-txt">
                        @if ($periodEnd)
                            <time datetime="{{ $periodEnd->toIso8601String() }}">{{ $periodEnd->format('M j, Y') }}</time>
                        @else
                            {{ __('Not scheduled') }}
                        @endif
                    </p>
                </div>

                <a href="{{ route('support.index') }}" wire:navigate class="mt-4 inline-flex min-h-10 items-center gap-2 text-xs font-extrabold text-primary transition hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ __('Need help with your plan?') }}
                    <flux:icon.arrow-right class="size-4" />
                </a>
            </div>
        </aside>
    </section>

    <section class="space-y-4" aria-labelledby="seller-plan-features-title">
        <div>
            <h2 id="seller-plan-features-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Included features and limits') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('These are the benefits attached to your current seller plan.') }}</p>
        </div>

        @if ($features->isNotEmpty())
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($features as $feature)
                    @php
                        $included = match ($feature['value_type']) {
                            'boolean' => $feature['bool_value'],
                            'limit' => true,
                            'text' => filled($feature['text_value']),
                            default => false,
                        };
                        $featureValue = match ($feature['value_type']) {
                            'boolean' => $feature['bool_value'] ? __('Included') : __('Not included'),
                            'limit' => $feature['is_unlimited'] ? __('Unlimited') : number_format((int) $feature['limit_value']),
                            'text' => (string) $feature['text_value'],
                            default => '',
                        };
                    @endphp
                    <article wire:key="seller-plan-feature-{{ $feature['key'] }}" class="flex items-start gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
                        <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-xl {{ $included ? 'bg-primary/10 text-primary' : 'bg-surface-2 text-muted' }}">
                            @if ($included)
                                <flux:icon.check class="size-4" />
                            @else
                                <flux:icon.minus class="size-4" />
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-xs font-bold leading-relaxed text-muted">{{ $feature['label'] }}</h3>
                            <p class="mt-1 text-sm font-extrabold text-txt">{{ $featureValue }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-ui.empty-state
                icon="tag"
                :title="__('Plan features are unavailable')"
                :text="__('Your subscription is active, but there are no feature details to display right now.')"
            />
        @endif
    </section>

    <section class="space-y-4" aria-labelledby="seller-plan-invoices-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="seller-plan-invoices-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Billing history') }}</h2>
                <p class="mt-1 text-xs text-muted">{{ __('Seller plan payments are charged to your wallet.') }}</p>
            </div>
            <span class="text-xs font-bold text-muted">{{ trans_choice(':count invoice|:count invoices', $invoices->total(), ['count' => number_format($invoices->total())]) }}</span>
        </div>

        @if ($invoices->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-soft">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[42rem] text-left text-xs">
                        <thead class="bg-surface-2 text-[10px] font-extrabold uppercase tracking-wider text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3.5">{{ __('Invoice') }}</th>
                                <th scope="col" class="px-4 py-3.5">{{ __('Billing period') }}</th>
                                <th scope="col" class="px-4 py-3.5">{{ __('Status') }}</th>
                                <th scope="col" class="px-4 py-3.5 text-right">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($invoices as $invoice)
                                @php
                                    [$invoiceStatusLabel, $invoiceStatusClasses] = match ($invoice->status) {
                                        'paid' => [__('Paid'), 'bg-success-soft text-success-ink'],
                                        'open' => [__('Open'), 'bg-warning-soft text-warning-ink'],
                                        'failed' => [__('Failed'), 'bg-danger/10 text-danger'],
                                        'void' => [__('Voided'), 'bg-surface-2 text-muted'],
                                        default => [str($invoice->status)->replace('_', ' ')->headline()->toString(), 'bg-surface-2 text-muted'],
                                    };
                                @endphp
                                <tr wire:key="seller-plan-invoice-{{ $invoice->getKey() }}" class="transition hover:bg-surface-2/50">
                                    <td class="px-4 py-4">
                                        <span class="block font-extrabold text-txt">{{ $invoice->number }}</span>
                                        <time class="mt-1 block text-[10px] text-muted" datetime="{{ ($invoice->paid_at ?? $invoice->created_at)->toIso8601String() }}">
                                            {{ ($invoice->paid_at ?? $invoice->created_at)->format('M j, Y') }}
                                        </time>
                                    </td>
                                    <td class="px-4 py-4 text-muted">
                                        {{ $invoice->period_start->format('M j, Y') }}
                                        <span class="px-1 text-muted/60">–</span>
                                        {{ $invoice->period_end->format('M j, Y') }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $invoiceStatusClasses }}">{{ $invoiceStatusLabel }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-right font-extrabold tabular-nums text-txt">
                                        {{ \App\Support\Marketplace\MoneyFormatter::format($invoice->amount, $invoice->currency_code) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($invoices->hasPages())
                <div>{{ $invoices->links() }}</div>
            @endif
        @else
            <x-ui.empty-state
                icon="receipt"
                :title="__('No billing history yet')"
                :text="__('Invoices for your seller plan will appear here after a payment is processed.')"
            >
                <x-slot:action>
                    <a href="{{ route('support.index') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line px-4 text-xs font-extrabold text-txt transition hover:bg-surface-2">
                        {{ __('Contact support') }}
                    </a>
                </x-slot:action>
            </x-ui.empty-state>
        @endif
    </section>
</div>
