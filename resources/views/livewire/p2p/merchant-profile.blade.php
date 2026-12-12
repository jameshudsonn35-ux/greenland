@php
    use App\Enums\P2pMerchantStatus;

    $statusTone = match ($merchant?->status) {
        P2pMerchantStatus::Approved => 'bg-success/10 text-success ring-success/20',
        P2pMerchantStatus::Pending => 'bg-warning/10 text-warning ring-warning/20',
        P2pMerchantStatus::Rejected, P2pMerchantStatus::Suspended => 'bg-danger/10 text-danger ring-danger/20',
        default => 'bg-surface-2 text-muted ring-line',
    };
    $completionRate = $merchant?->completionRate();
    $positiveRate = $merchant?->positiveRate();
    $averageReleaseMinutes = $merchant?->averageReleaseMinutes();
    $needsTermsAcceptance = $merchant?->terms_accepted_at === null;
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
                    <x-lucide-user-round class="size-4" aria-hidden="true" />
                    {{ __('P2P merchant workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Your P2P merchant profile') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Manage the name buyers see, check your application status, and keep track of your P2P selling performance.') }}</p>
            </div>
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('P2P profile actions') }}">
                @if ($merchant)
                    <a href="{{ route('merchant.p2p.ads') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                        <x-lucide-arrow-left-right class="size-4" aria-hidden="true" />
                        {{ __('Manage sell offers') }}
                    </a>
                    <a href="{{ route('merchant.p2p.orders') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                        {{ __('Selling orders') }}
                    </a>
                @endif
                <a href="{{ route('p2p.market') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">
                    {{ __('P2P marketplace') }}
                    <x-lucide-arrow-up-right class="size-4" aria-hidden="true" />
                </a>
            </nav>
        </div>
    </header>

    @error('profile')
        <x-ui.alert variant="danger" :title="__('The merchant profile could not be saved')">{{ $message }}</x-ui.alert>
    @enderror

    @if (! $merchant)
        <x-ui.alert variant="warning" :title="__('Set up your merchant profile first')">
            {{ __('Create your P2P merchant profile before opening your sell offers or selling orders. New merchant profiles are reviewed before offer publishing is enabled.') }}
        </x-ui.alert>
    @elseif ($merchant->status === P2pMerchantStatus::Pending)
        <x-ui.alert variant="warning" :title="__('Your merchant application is under review')">
            {{ __('You can review your workspace, but you will be able to publish sell offers after staff approves your profile.') }}
        </x-ui.alert>
    @elseif ($merchant->status === P2pMerchantStatus::Approved)
        <x-ui.alert variant="success" :title="__('Your merchant profile is approved')">
            {{ __('Your profile is ready. You can manage sell offers and buyer orders from this workspace.') }}
        </x-ui.alert>
    @elseif ($merchant->status === P2pMerchantStatus::Rejected)
        <x-ui.alert variant="warning" :title="__('Your merchant application was not approved')">
            {{ __('Review the staff note below and contact support if you need help with the decision.') }}
        </x-ui.alert>
    @elseif ($merchant->status === P2pMerchantStatus::Suspended)
        <x-ui.alert variant="warning" :title="__('P2P trading is suspended for this profile')">
            {{ __('Your profile remains available, but you cannot publish or resume sell offers while trading is suspended.') }}
        </x-ui.alert>
    @endif

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-5">
            <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="merchant-profile-title">
                <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-ui.avatar :name="$merchant?->display_name ?? $user->name" :src="$user->avatar" size="sm" />
                        <div class="min-w-0">
                            <h2 id="merchant-profile-title" class="truncate text-base font-extrabold text-txt">{{ $merchant?->display_name ?? __('Complete your merchant profile') }}</h2>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $user->name }}</p>
                        </div>
                    </div>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold ring-1 {{ $statusTone }}">
                        @if ($merchant?->status === P2pMerchantStatus::Approved)
                            <x-lucide-shield-check class="size-3.5" aria-hidden="true" />
                        @elseif ($merchant?->status === P2pMerchantStatus::Pending)
                            <x-lucide-clock-3 class="size-3.5" aria-hidden="true" />
                        @endif
                        {{ $merchant?->status?->label() ?? __('Setup required') }}
                    </span>
                </div>

                <form wire:submit="saveProfile" class="space-y-5 pt-5">
                    <div>
                        <label for="p2p-display-name" class="mb-2 block text-xs font-bold text-txt">{{ __('Public merchant name') }}</label>
                        <input
                            id="p2p-display-name"
                            type="text"
                            wire:model="displayName"
                            maxlength="60"
                            autocomplete="organization"
                            class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
                            placeholder="{{ __('The name buyers will see on your offers') }}"
                        >
                        @error('displayName')
                            <p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>
                        @else
                            <p class="mt-1.5 text-[11px] leading-relaxed text-muted">{{ __('This name appears on your P2P offers. Your account email is not shown to buyers.') }}</p>
                        @enderror
                    </div>

                    @if ($needsTermsAcceptance)
                        <div class="space-y-3 rounded-2xl border border-line bg-surface-2/70 p-4">
                            <div>
                                <h3 class="text-xs font-extrabold text-txt">{{ __('P2P seller responsibilities') }}</h3>
                                <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-muted">
                                    <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-3.5 shrink-0 text-success" aria-hidden="true" />{{ __('Keep offer prices, limits and terms accurate.') }}</li>
                                    <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-3.5 shrink-0 text-success" aria-hidden="true" />{{ __('Respond to buyers within the time shown on your offer.') }}</li>
                                    <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-3.5 shrink-0 text-success" aria-hidden="true" />{{ __('Follow the protected P2P order flow when sending crypto.') }}</li>
                                </ul>
                                <a href="{{ route('safety') }}" wire:navigate class="mt-3 inline-flex items-center gap-1 text-[11px] font-bold text-primary hover:underline">
                                    {{ __('Read the safety guide') }}
                                    <x-lucide-arrow-up-right class="size-3.5" aria-hidden="true" />
                                </a>
                            </div>
                            <label class="flex items-start gap-2.5 text-xs leading-relaxed text-txt">
                                <input type="checkbox" wire:model="acceptTerms" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                                <span>{{ __('I agree to follow the P2P seller responsibilities and safety requirements.') }}</span>
                            </label>
                            @error('acceptTerms')
                                <p class="text-xs text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif ($merchant?->terms_accepted_at)
                        <p class="flex items-center gap-2 text-[11px] text-muted">
                            <x-lucide-check class="size-4 text-success" aria-hidden="true" />
                            {{ __('Seller terms accepted :date', ['date' => $merchant->terms_accepted_at->format('M j, Y')]) }}
                        </p>
                    @endif

                    <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[11px] leading-relaxed text-muted">{{ __('Only your public merchant name is editable here. Approval and performance records are managed by the platform.') }}</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveProfile" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                            <span wire:loading.remove wire:target="saveProfile">{{ $merchant ? __('Save profile') : __('Create merchant profile') }}</span>
                            <span wire:loading wire:target="saveProfile">{{ __('Saving…') }}</span>
                        </button>
                    </div>
                </form>

                @if ($merchant?->review_note)
                    <div class="mt-5 rounded-2xl border border-warning/20 bg-warning/5 p-4">
                        <h3 class="text-xs font-extrabold text-txt">{{ __('Latest staff note') }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ $merchant->review_note }}</p>
                        @if ($merchant->reviewed_at)
                            <p class="mt-2 text-[10px] font-semibold text-muted">{{ __('Reviewed :date', ['date' => $merchant->reviewed_at->format('M j, Y')]) }}</p>
                        @endif
                    </div>
                @endif
            </section>

            @if ($merchant)
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="merchant-performance-title">
                    <div class="mb-4">
                        <h2 id="merchant-performance-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Trading performance') }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Your P2P record helps buyers understand your experience and reliability.') }}</p>
                    </div>
                    <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Completed trades') }}</dt>
                            <dd class="mt-2 text-2xl font-extrabold tabular-nums text-txt">{{ number_format($merchant->completed_count) }}</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Completion rate') }}</dt>
                            <dd class="mt-2 text-2xl font-extrabold tabular-nums text-txt">{{ $completionRate !== null ? $completionRate.'%' : '—' }}</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Positive feedback') }}</dt>
                            <dd class="mt-2 text-2xl font-extrabold tabular-nums text-txt">{{ $positiveRate !== null ? $positiveRate.'%' : '—' }}</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/60 p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Average release time') }}</dt>
                            <dd class="mt-2 text-2xl font-extrabold tabular-nums text-txt">
                                {{ $averageReleaseMinutes !== null ? trans_choice(':count min|:count mins', $averageReleaseMinutes, ['count' => $averageReleaseMinutes]) : '—' }}
                            </dd>
                        </div>
                    </dl>
                    <div class="mt-3 grid gap-3 text-xs sm:grid-cols-3">
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-3">
                            <span class="text-muted">{{ __('Cancelled trades') }}</span>
                            <span class="font-extrabold tabular-nums text-txt">{{ number_format($merchant->cancelled_count) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-3">
                            <span class="text-muted">{{ __('Negative feedback') }}</span>
                            <span class="font-extrabold tabular-nums text-txt">{{ number_format($merchant->negative_count) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-3">
                            <span class="text-muted">{{ __('Disputes lost') }}</span>
                            <span class="font-extrabold tabular-nums text-txt">{{ number_format($merchant->disputes_lost) }}</span>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="rounded-2xl border border-line bg-surface p-4 shadow-soft">
                <div class="flex items-center justify-between gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-primary-soft text-primary">
                        <x-lucide-arrow-left-right class="size-5" aria-hidden="true" />
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-extrabold ring-1 {{ $statusTone }}">
                        {{ $merchant?->status?->label() ?? __('Not started') }}
                    </span>
                </div>
                <h2 class="mt-3 text-sm font-extrabold text-txt">{{ __('P2P seller workspace') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Your profile, sell offers and buyer orders are managed separately from your public storefront.') }}</p>
                <dl class="mt-4 space-y-2 border-t border-line pt-4 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">{{ __('Active offers') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ number_format($activeAdCount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">{{ __('All offers') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ number_format($totalAdCount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">{{ __('Open orders') }}</dt>
                        <dd class="font-extrabold tabular-nums text-txt">{{ number_format($openOrderCount) }}</dd>
                    </div>
                </dl>
                @if ($merchant)
                    <p class="mt-4 border-t border-line pt-4 text-[11px] text-muted">
                        {{ __('Member since :date', ['date' => $merchant->created_at->format('M j, Y')]) }}
                    </p>
                @endif
            </section>

            <section class="rounded-2xl border border-primary/20 bg-primary-soft/40 p-4">
                <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                    <x-lucide-shield-check class="size-4" aria-hidden="true" />
                </span>
                <h2 class="mt-3 text-sm font-extrabold text-txt">{{ __('Keep your profile trustworthy') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Use a recognizable merchant name, keep your offer details accurate, and handle every trade through the protected order flow.') }}</p>
            </section>
        </aside>
    </div>
</div>
