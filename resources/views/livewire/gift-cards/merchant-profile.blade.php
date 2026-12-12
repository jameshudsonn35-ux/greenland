@php
    $storeStatusTone = match ($storeProfile->status) {
        'active' => 'bg-success/10 text-success ring-success/20',
        'suspended' => 'bg-danger/10 text-danger ring-danger/20',
        default => 'bg-warning/10 text-warning ring-warning/20',
    };
    $readinessItems = [
        [__('Verified email'), $emailVerified, __('Your existing account email must be verified.')],
        [__('Business store'), filled($storeProfile->store_name) && filled($storeProfile->slug), __('Your store profile is managed in Business settings.')],
        [__('Paid seller plan'), $hasPaidListingsAccess, __('Your plan must include gift-card listings.')],
        [__('Identity verification'), ! $requiresSellerVerification, __('Required before publishing when seller verification is enabled.')],
        [__('Gift-card checkout'), $checkoutAvailable, __('Checkout must be enabled for buyers to place orders.')],
    ];
@endphp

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

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                    {{ __('Gift-card seller workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Your gift-card seller profile') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Review the account and store details used by the gift-card marketplace, along with your selling activity and requirements.') }}</p>
            </div>
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('Gift-card profile actions') }}">
                <a href="{{ route('giftcards.merchant-offers') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                    <x-heroicon-o-tag class="size-4" aria-hidden="true" />
                    {{ __('Manage offers') }}
                </a>
                <a href="{{ route('seller.giftcards.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Selling orders') }}</a>
                <a href="{{ route('giftcards.marketplace') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                    {{ __('Marketplace') }}
                    <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                </a>
            </nav>
        </div>
    </header>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="gift-card-identity-title">
                <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-ui.avatar :name="$user->name" :src="$user->avatar" size="sm" />
                        <div class="min-w-0">
                            <h2 id="gift-card-identity-title" class="truncate text-base font-extrabold text-txt">{{ $user->name }}</h2>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ __('This is the seller identity shown in the gift-card marketplace.') }}</p>
                        </div>
                    </div>
                    <span @class([
                        'inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold ring-1',
                        'bg-success/10 text-success ring-success/20' => $emailVerified,
                        'bg-warning/10 text-warning ring-warning/20' => ! $emailVerified,
                    ])>
                        @if ($emailVerified)
                            <x-lucide-shield-check class="size-3.5" aria-hidden="true" />
                        @else
                            <x-lucide-clock-3 class="size-3.5" aria-hidden="true" />
                        @endif
                        {{ $emailVerified ? __('Verified account') : __('Email verification needed') }}
                    </span>
                </div>

                <div class="grid gap-4 pt-5 sm:grid-cols-2">
                    <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-xs font-extrabold text-txt">{{ __('Business storefront') }}</h3>
                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 {{ $storeStatusTone }}">{{ __(ucfirst(str_replace('_', ' ', $storeProfile->status))) }}</span>
                        </div>
                        <p class="mt-2 truncate text-sm font-bold text-txt">{{ $storeProfile->store_name }}</p>
                        @if ($storeProfile->tagline)
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-muted">{{ $storeProfile->tagline }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ $storeUrl }}" wire:navigate class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-[11px] font-bold text-txt transition hover:border-primary/40">{{ __('View storefront') }}</a>
                            <a href="{{ $storeSettingsUrl }}" wire:navigate class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-[11px] font-bold text-primary transition hover:border-primary/40">{{ __('Edit store profile') }}</a>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                        <h3 class="text-xs font-extrabold text-txt">{{ __('Account identity') }}</h3>
                        <p class="mt-2 text-xs leading-relaxed text-muted">{{ __('The gift-card browser uses your existing account name and avatar. There is no separate gift-card name to maintain.') }}</p>
                        <a href="{{ $accountSettingsUrl }}" wire:navigate class="mt-4 inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-[11px] font-bold text-primary transition hover:border-primary/40">{{ __('Edit account profile') }}</a>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="gift-card-performance-title">
                <div class="mb-4">
                    <h2 id="gift-card-performance-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Your gift-card activity') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Activity is calculated from your existing offers and protected orders.') }}</p>
                </div>
                <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="min-h-28 rounded-2xl border border-line bg-surface-2/60 p-3.5 transition hover:border-primary/30 hover:bg-surface">
                        <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary ring-1 ring-inset ring-primary/15">
                            <x-heroicon-o-tag class="size-4" aria-hidden="true" />
                        </span>
                        <dt class="mt-3 text-[10px] font-extrabold uppercase leading-snug tracking-wider text-muted">{{ __('Active offers') }}</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($activeOfferCount) }}</dd>
                    </div>
                    <div class="min-h-28 rounded-2xl border border-line bg-surface-2/60 p-3.5 transition hover:border-info/30 hover:bg-surface">
                        <span class="grid size-9 place-items-center rounded-xl bg-info/10 text-info ring-1 ring-inset ring-info/15">
                            <x-heroicon-o-gift class="size-4" aria-hidden="true" />
                        </span>
                        <dt class="mt-3 text-[10px] font-extrabold uppercase leading-snug tracking-wider text-muted">{{ __('All offers') }}</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($totalOfferCount) }}</dd>
                    </div>
                    <div class="min-h-28 rounded-2xl border border-line bg-surface-2/60 p-3.5 transition hover:border-warning/30 hover:bg-surface">
                        <span class="grid size-9 place-items-center rounded-xl bg-warning/10 text-warning ring-1 ring-inset ring-warning/15">
                            <x-lucide-clock-3 class="size-4" aria-hidden="true" />
                        </span>
                        <dt class="mt-3 text-[10px] font-extrabold uppercase leading-snug tracking-wider text-muted">{{ __('Awaiting delivery') }}</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($awaitingDeliveryCount) }}</dd>
                    </div>
                    <div class="min-h-28 rounded-2xl border border-line bg-surface-2/60 p-3.5 transition hover:border-success/30 hover:bg-surface">
                        <span class="grid size-9 place-items-center rounded-xl bg-success/10 text-success ring-1 ring-inset ring-success/15">
                            <flux:icon.check-circle class="size-4" aria-hidden="true" />
                        </span>
                        <dt class="mt-3 text-[10px] font-extrabold uppercase leading-snug tracking-wider text-muted">{{ __('Completed orders') }}</dt>
                        <dd class="mt-1 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($completedOrderCount) }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
                <h2 class="text-sm font-extrabold text-txt">{{ __('Gift-card selling requirements') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('These are checked by the existing business and offer flows.') }}</p>
                <ul class="mt-4 space-y-3 border-t border-line pt-4">
                    @foreach ($readinessItems as [$label, $ready, $description])
                        <li wire:key="gift-card-requirement-{{ $loop->index }}" class="flex items-start gap-2.5">
                            <span @class([
                                'mt-0.5 grid size-5 shrink-0 place-items-center rounded-full',
                                'bg-success/10 text-success' => $ready,
                                'bg-warning/10 text-warning' => ! $ready,
                            ])>
                                @if ($ready)
                                    <x-lucide-check class="size-3.5" aria-hidden="true" />
                                @else
                                    <x-lucide-minus class="size-3.5" aria-hidden="true" />
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs font-bold text-txt">{{ $label }}</span>
                                <span class="mt-0.5 block text-[11px] leading-relaxed text-muted">{{ $description }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if (! $hasPaidListingsAccess)
                    <a href="{{ route('seller.plan') }}" wire:navigate class="mt-4 inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-line px-3 text-xs font-bold text-primary transition hover:bg-primary-soft">{{ __('Review seller plan') }}</a>
                @elseif ($requiresSellerVerification)
                    <a href="{{ route('merchant.kyc') }}" wire:navigate class="mt-4 inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-line px-3 text-xs font-bold text-primary transition hover:bg-primary-soft">{{ __('Continue verification') }}</a>
                @endif
            </section>

            <section class="rounded-2xl border border-primary/20 bg-primary-soft/40 p-4">
                <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                    <x-lucide-shield-check class="size-4" aria-hidden="true" />
                </span>
                <h2 class="mt-3 text-sm font-extrabold text-txt">{{ __('Use protected delivery') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Deliver card details only through a paid order. Buyers verify the card before funds are released.') }}</p>
                <a href="{{ route('giftcards.help') }}" wire:navigate class="mt-3 inline-flex items-center gap-1 text-[11px] font-bold text-primary hover:underline">
                    {{ __('How gift-card trading works') }}
                    <x-lucide-arrow-up-right class="size-3.5" aria-hidden="true" />
                </a>
            </section>
        </aside>
    </div>
</div>
