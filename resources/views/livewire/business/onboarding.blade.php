@php
    $stepTitles = [
        'intro' => __('Apply for a business account'),
        'plans' => __('Choose your seller plan'),
        'store' => __('Set up your storefront'),
        'verify' => __('Identity verification'),
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-6">
    <header>
        <p class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-primary">{{ __('Seller onboarding') }}</p>
        <h1 class="mt-1 text-xl font-extrabold tracking-tight text-txt sm:text-2xl">{{ $stepTitles[$step] ?? __('Business account setup') }}</h1>
    </header>

    @if ($step === 'intro')
        <section class="relative isolate overflow-hidden rounded-3xl border border-primary/20 bg-primary-deep bg-brand-dark text-white shadow-lift">
            <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full bg-info/10 blur-3xl" aria-hidden="true"></div>
            <div class="relative grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-center lg:gap-10 lg:p-9">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-white/75">{{ __('A simple way to start selling') }}</p>
                    <h2 class="mt-3 max-w-2xl text-2xl font-extrabold leading-tight tracking-tight text-white sm:text-3xl">{{ __($intro['title'] ?? '') }}</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/75">{{ __('Choose the seller plan that fits your business and create your store. You can verify now or return later from account settings; verification may be required before you can sell.') }}</p>
                    <button type="button" wire:click="beginPlans" class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-extrabold text-primary-deep shadow-sm transition hover:-translate-y-0.5 hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-primary-deep">
                        {{ __('Explore seller plans') }}
                        <flux:icon.arrow-right class="size-4" />
                    </button>
                </div>

                <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                    @foreach (($intro['benefits'] ?? []) as $benefit)
                        <article wire:key="business-benefit-{{ $loop->index }}" class="rounded-2xl border border-white/15 bg-white/10 p-4 shadow-sm backdrop-blur">
                            <span class="grid size-9 place-items-center rounded-xl bg-white/15 text-white ring-1 ring-white/20">
                                <flux:icon :name="$benefit['icon'] ?? 'check'" class="size-4" />
                            </span>
                            <h3 class="mt-3 text-sm font-extrabold text-white">{{ __($benefit['title'] ?? '') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-white/75">{{ __($benefit['description'] ?? '') }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="grid gap-3 sm:grid-cols-3" aria-label="{{ __('Business account setup') }}">
            @foreach ([
                ['1', __('Choose a plan'), __('Review the seller plan features and the exact wallet price before you confirm.')],
                ['2', __('Create your store'), __('Set your store name, public link, country, and business description.')],
                ['3', __('Verify your account'), __('Start verification now or return later. Some seller features require an approved verification.')],
            ] as [$number, $title, $description])
                <article wire:key="business-onboarding-step-{{ $number }}" class="rounded-2xl border border-line bg-surface p-4">
                    <span class="grid size-8 place-items-center rounded-full bg-primary-soft text-xs font-extrabold text-primary">{{ $number }}</span>
                    <h3 class="mt-3 text-sm font-extrabold text-txt">{{ $title }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ $description }}</p>
                </article>
            @endforeach
        </section>
    @elseif ($step === 'plans')
        <section class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold tracking-tight text-txt">{{ __('Choose the plan that fits your business') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('Prices and included features are loaded from the current seller plan settings.') }}</p>
                </div>
                @if ($currencies->isNotEmpty())
                    <label class="block w-full space-y-1.5 text-xs font-bold text-txt sm:w-64">
                        <span>{{ __('Paying currency') }}</span>
                        <select wire:model.live="currencyCode" class="w-full rounded-xl border border-line bg-surface px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @foreach ($currencies as $currency)
                                <option wire:key="business-currency-{{ $currency->code }}" value="{{ $currency->code }}">
                                    @if ($currency->symbol !== '')
                                        {{ $currency->symbol }}
                                    @endif
                                    {{ $currency->code }} — {{ $currency->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>

            @if ($currencies->isEmpty())
                <div class="rounded-2xl border border-warning/30 bg-warning-soft p-5 text-sm text-warning-ink" role="status">
                    {{ __('Seller plans are not available for wallet payment right now. Please check back later or contact support.') }}
                </div>
            @else
                <div class="flex justify-center">
                    <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Billing interval') }}">
                        <button type="button" wire:click="setBillingCycle('monthly')" aria-pressed="{{ $billingCycle === 'monthly' ? 'true' : 'false' }}"
                                class="rounded-lg px-4 py-2 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 {{ $billingCycle === 'monthly' ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted hover:bg-surface hover:text-txt' }}">{{ __('Monthly') }}</button>
                        <button type="button" wire:click="setBillingCycle('yearly')" aria-pressed="{{ $billingCycle === 'yearly' ? 'true' : 'false' }}"
                                class="rounded-lg px-4 py-2 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 {{ $billingCycle === 'yearly' ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted hover:bg-surface hover:text-txt' }}">{{ __('Yearly') }}</button>
                    </div>
                </div>

                @error('plan')
                    <p class="rounded-xl border border-danger/30 bg-danger/10 p-3 text-xs text-danger" role="alert">{{ $message }}</p>
                @enderror

                @if ($prices->isEmpty())
                    <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                        <flux:icon.credit-card class="mx-auto size-8 text-muted" />
                        <h3 class="mt-3 text-sm font-extrabold text-txt">{{ __('No plans are available for this interval') }}</h3>
                        <p class="mt-1 text-xs text-muted">{{ __('Choose another billing interval or currency to see available plans.') }}</p>
                    </div>
                @else
                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($prices as $price)
                            <x-business.onboarding-plan-card
                                :plan="$price->plan"
                                :price="$price"
                                :wallet-balance="$walletBalances[$price->currency_code] ?? '0'"
                            />
                        @endforeach
                    </div>
                @endif
            @endif
        </section>

        @if ($selectedPrice)
            <div class="fixed inset-0 z-[95] flex items-end justify-center bg-black/55 backdrop-blur-sm sm:items-center sm:p-4"
                 x-data x-trap.noscroll="true" @keydown.escape.window="$wire.closeConfirmation()">
                <button type="button" class="absolute inset-0 size-full cursor-default" wire:click="closeConfirmation" aria-label="{{ __('Close confirmation') }}"></button>
                <section role="dialog" aria-modal="true" aria-labelledby="plan-confirm-title" class="relative z-10 w-full max-w-lg overflow-hidden rounded-t-3xl border border-line bg-surface shadow-soft sm:rounded-2xl">
                    <header class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                        <div>
                            <h2 id="plan-confirm-title" class="text-base font-extrabold text-txt">{{ __('Confirm your seller plan') }}</h2>
                            <p class="mt-1 text-[11px] text-muted">{{ __('Review the amount and wallet currency before paying.') }}</p>
                        </div>
                        <button type="button" wire:click="closeConfirmation" class="grid size-9 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt" aria-label="{{ __('Close') }}">
                            <flux:icon.x-mark class="size-5" />
                        </button>
                    </header>

                    <div class="space-y-4 px-5 py-5">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-bold text-txt">{{ $selectedPrice->plan->name }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ ucfirst($selectedPrice->billing_cycle) }} · {{ __('one billing period') }}</p>
                            </div>
                            <p class="text-lg font-extrabold tabular-nums text-txt">{{ \App\Support\Marketplace\MoneyFormatter::format($selectedPrice->amount, $selectedPrice->currency_code) }}</p>
                        </div>

                        <div class="flex items-center justify-between rounded-xl bg-surface-2 p-3.5">
                            <span class="text-xs text-muted">{{ __('Available wallet balance') }}</span>
                            <span class="text-xs font-bold tabular-nums {{ $selectedSufficient ? 'text-success' : 'text-danger' }}">
                                {{ \App\Support\Marketplace\MoneyFormatter::format($selectedBalance, $selectedPrice->currency_code) }}
                            </span>
                        </div>

                        @unless ($selectedSufficient)
                            <div class="flex items-start gap-2.5 rounded-xl border border-danger/30 bg-danger/10 p-3.5">
                                <flux:icon.exclamation-circle class="mt-0.5 size-4 shrink-0 text-danger" />
                                <div>
                                    <p class="text-xs font-bold text-danger">{{ __('Insufficient balance') }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">{{ __('Add funds to your :currency wallet, then return to finish signup.', ['currency' => $selectedPrice->currency_code]) }}</p>
                                    <a href="{{ route('wallet.deposit.index') }}" wire:navigate class="mt-3 inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-primary px-3 py-2 text-xs font-bold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                        <flux:icon.plus class="size-4" /> {{ __('Add funds') }}
                                    </a>
                                </div>
                            </div>
                        @endunless

                        <p class="rounded-xl border border-line p-3.5 text-[11px] leading-relaxed text-muted">
                            {{ __('Auto-renewal is off. Your plan stays active for this billing period; renewal options can be managed later.') }}
                        </p>

                        @error('pay')
                            <p class="rounded-xl bg-danger/10 p-3 text-xs text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-line bg-surface-2 p-4 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeConfirmation" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-line bg-surface px-4 text-sm font-bold text-txt transition hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 sm:w-auto">{{ __('Cancel') }}</button>
                        <button type="button" wire:click="pay" wire:loading.attr="disabled" wire:target="pay" @disabled(! $selectedSufficient) class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                            <span wire:loading.remove wire:target="pay" class="inline-flex items-center gap-2"><flux:icon.lock-closed class="size-4" /> {{ __('Pay now') }}</span>
                            <span wire:loading wire:target="pay" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> {{ __('Processing…') }}</span>
                        </button>
                    </footer>
                </section>
            </div>
        @endif
    @elseif ($step === 'store')
        <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <form wire:submit="saveStore" class="space-y-5 rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                <div>
                    <span class="inline-flex items-center rounded-full bg-success-soft px-3 py-1 text-[10px] font-extrabold uppercase tracking-wide text-success-ink">{{ __('Plan payment confirmed') }}</span>
                    <h2 class="mt-3 text-lg font-extrabold tracking-tight text-txt">{{ __('Tell customers about your store') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Start with the details customers need to recognize and understand your business.') }}</p>
                </div>

                @error('store')
                    <p class="rounded-xl border border-danger/30 bg-danger/10 p-3 text-xs text-danger" role="alert">{{ $message }}</p>
                @enderror

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="store_name" class="mb-2 block text-xs font-bold text-txt">{{ __('Store name') }}</label>
                        <input id="store_name" type="text" wire:model.live.debounce.400ms="store_name" maxlength="60" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" autocomplete="organization">
                        @error('store_name')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="store_slug" class="mb-2 block text-xs font-bold text-txt">{{ __('Public store link') }}</label>
                        <div class="flex items-center rounded-xl border border-line bg-surface-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                            <span class="shrink-0 pl-3 text-xs text-muted">/store/</span>
                            <input id="store_slug" type="text" wire:model.live.debounce.300ms="slug" maxlength="120" autocomplete="off" class="w-full min-w-0 bg-transparent px-2 py-3 text-sm font-semibold text-txt outline-none">
                        </div>
                        @error('slug')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@else<p class="mt-1.5 text-[11px] text-muted">{{ __('Use lowercase letters, numbers, and dashes.') }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="store_tagline" class="mb-2 block text-xs font-bold text-txt">{{ __('Tagline') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="store_tagline" type="text" wire:model="tagline" maxlength="90" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('One line that tells customers what you do') }}">
                        @error('tagline')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="country_code" class="mb-2 block text-xs font-bold text-txt">{{ __('Country') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <select id="country_code" wire:model="country_code" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            <option value="">{{ __('Select country') }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->iso2 }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                        @error('country_code')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="support_hours" class="mb-2 block text-xs font-bold text-txt">{{ __('Support hours') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="support_hours" type="text" wire:model="support_hours" maxlength="80" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('e.g. Mon–Sat, 9am–5pm') }}">
                        @error('support_hours')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="store_bio" class="mb-2 block text-xs font-bold text-txt">{{ __('About your store') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="store_bio" wire:model="bio" rows="4" maxlength="600" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('What you sell and what customers can expect from you.') }}"></textarea>
                        @error('bio')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@else<p class="mt-1.5 text-[11px] text-muted">{{ __('Keep it clear and focused on your business.') }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="store_announcement" class="mb-2 block text-xs font-bold text-txt">{{ __('Store announcement') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <input id="store_announcement" type="text" wire:model="announcement" maxlength="200" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('A short update customers should know') }}">
                        @error('announcement')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="store_policies" class="mb-2 block text-xs font-bold text-txt">{{ __('Delivery and support policy') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                        <textarea id="store_policies" wire:model="policies" rows="3" maxlength="1000" class="w-full resize-y rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm leading-relaxed text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="{{ __('Explain how you deliver and support customers after a sale.') }}"></textarea>
                        @error('policies')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-4 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="max-w-lg text-[11px] leading-relaxed text-muted">{{ __('You can continue to your dashboard after saving. Identity verification can be completed later.') }}</p>
                    <button type="submit" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-wait disabled:opacity-60 sm:w-auto" wire:loading.attr="disabled" wire:target="saveStore">
                        <span wire:loading.remove wire:target="saveStore" class="inline-flex items-center gap-2"><flux:icon.check class="size-4" /> {{ __('Save and continue') }}</span>
                        <span wire:loading wire:target="saveStore" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-primary-foreground/40 border-t-primary-foreground"></span> {{ __('Saving…') }}</span>
                    </button>
                </div>
            </form>

            <aside class="space-y-4 self-start xl:sticky xl:top-24">
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary"><flux:icon.building-storefront class="size-5" /></span>
                    <h3 class="mt-3 text-sm font-extrabold text-txt">{{ __('Your store, your identity') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('A clear name, memorable link, and useful description help customers know who they are buying from.') }}</p>
                </div>
                @if ($subscription)
                    <section class="relative isolate overflow-hidden rounded-3xl border border-primary/20 bg-primary-soft/40 p-5 shadow-soft">
                        <div class="pointer-events-none absolute -right-10 -top-10 size-32 rounded-full bg-primary/10 blur-2xl" aria-hidden="true"></div>
                        <div class="relative flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                                    <flux:icon.building-storefront class="size-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary">{{ __('Selected seller plan') }}</p>
                                    <h3 class="mt-1 truncate text-base font-extrabold tracking-tight text-txt">{{ $subscription->plan?->name }}</h3>
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-success-soft px-2.5 py-1 text-[10px] font-extrabold text-success-ink">
                                <flux:icon.check class="size-3" />
                                {{ __('Active') }}
                            </span>
                        </div>
                        <div class="relative mt-5 flex items-end justify-between gap-3 border-t border-primary/15 pt-4">
                            <div>
                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Plan price') }}</p>
                                <p class="mt-1 text-xl font-extrabold tracking-tight text-txt tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($subscription->amount, $subscription->currency_code) }}</p>
                            </div>
                            <span class="rounded-xl bg-surface px-3 py-2 text-xs font-bold text-muted">
                                / {{ $subscription->billing_cycle === 'yearly' ? __('year') : __('month') }}
                            </span>
                        </div>
                        <p class="relative mt-3 text-[11px] leading-relaxed text-muted">{{ __('Your plan remains active for this billing period.') }}</p>
                    </section>
                @endif
            </aside>
        </section>
    @elseif ($step === 'verify' && $subscription !== null && auth()->user()->sellerProfile()->exists())
        <x-business.kyc-preview :verification="$intro['verification'] ?? []" />
        @error('verify')
            <x-ui.alert variant="danger" :title="__('Could not continue to your dashboard')">{{ $message }}</x-ui.alert>
        @enderror
    @endif
</div>
