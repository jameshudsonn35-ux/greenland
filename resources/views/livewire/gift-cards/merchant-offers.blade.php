<section class="space-y-5">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <x-heroicon-o-building-storefront class="size-4" aria-hidden="true" />
                    {{ __('Gift-card seller workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Sell gift cards') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">{{ __('Create an offer, set your rate and limits, and deliver card details only after the buyer has paid.') }}</p>
            </div>
            <nav class="flex flex-wrap gap-2">
                <a href="{{ route('seller.giftcards.profile') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Seller profile') }}</a>
                <a href="{{ route('giftcards.marketplace') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20">{{ __('Marketplace') }}</a>
                <a href="{{ route('seller.giftcards.orders') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">{{ __('Selling orders') }}</a>
            </nav>
        </div>
    </header>

    @if ($notice !== '')
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @error('offer')
        <x-ui.alert variant="danger" :title="__('The offer could not be created')">{{ $message }}</x-ui.alert>
    @enderror
    @error('status')
        <x-ui.alert variant="danger" :title="__('The offer status could not be updated')">{{ $message }}</x-ui.alert>
    @enderror

    @unless ($hasPaidListingsAccess)
        <x-ui.alert variant="warning" :title="__('Gift-card listing access is unavailable')">
            {{ __('Publishing requires an active paid seller plan that includes gift-card listing access.') }}
            <x-slot:actions>
                <a href="{{ route('pricing') }}" wire:navigate>{{ __('View seller plans') }}</a>
            </x-slot:actions>
        </x-ui.alert>
    @elseif ($requiresSellerVerification)
        <x-ui.alert variant="warning" :title="__('Identity verification required')">
            {{ __('Complete identity verification before publishing gift-card offers.') }}
            <x-slot:actions>
                <a href="{{ route('merchant.kyc') }}" wire:navigate>{{ __('Continue verification') }} →</a>
            </x-slot:actions>
        </x-ui.alert>
    @elseif (! $canPost)
        <x-ui.alert variant="warning" :title="__('Offer publishing is temporarily unavailable')">
            {{ __('Wallet checkout and the currency settlement settings must be enabled before offers can be published.') }}
        </x-ui.alert>
    @endunless

    @if ($canPost)
        <form wire:submit="createOffer" class="space-y-5 rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
            <div>
                <h2 class="text-base font-extrabold text-txt">{{ __('Create a sell offer') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('New offers are reviewed before appearing publicly. Prices are per unit of gift-card currency.') }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Brand') }}</span>
                    <select wire:model="brandSlug" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                        <option value="">{{ __('Choose a brand') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                    @error('brandSlug')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Card format') }}</span>
                    <select wire:model="cardType" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                        @foreach ($cardTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Card currency') }}</span>
                    <select wire:model="cardCurrency" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                        <option value="">{{ __('Choose a currency') }}</option>
                        @foreach ($cardCurrencies as $currency)
                            <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                        @endforeach
                    </select>
                    @error('cardCurrency')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Card region (optional)') }}</span>
                    <input type="text" wire:model="cardRegion" maxlength="64" placeholder="{{ __('For example, United States') }}" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('cardRegion')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Payout currency') }}</span>
                    <select wire:model="payCurrency" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                        <option value="">{{ __('Choose a payout currency') }}</option>
                        @foreach ($payCurrencies as $currency)
                            <option value="{{ $currency->code }}">{{ $currency->code }}</option>
                        @endforeach
                    </select>
                    @error('payCurrency')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Rate per 1 :currency', ['currency' => $cardCurrency ?: '']) }}</span>
                    <input type="text" inputmode="decimal" wire:model="rate" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('rate')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Total card value') }}</span>
                    <input type="text" inputmode="decimal" wire:model="amount" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('amount')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Minimum order (optional)') }}</span>
                    <input type="text" inputmode="decimal" wire:model="minAmount" maxlength="40" placeholder="0.00" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('minAmount')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Maximum order (optional)') }}</span>
                    <input type="text" inputmode="decimal" wire:model="maxAmount" maxlength="40" placeholder="{{ __('Up to available amount') }}" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                    @error('maxAmount')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="text-xs font-bold text-txt">{{ __('Buyer payment window') }}</span>
                    <select wire:model="paymentWindowMinutes" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-surface-2 px-3 text-sm text-txt">
                        @foreach ([5, 10, 15, 20, 30, 60, 120] as $minutes)
                            <option value="{{ $minutes }}">{{ trans_choice(':count minute|:count minutes', $minutes, ['count' => $minutes]) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Terms for buyers (optional)') }}</span>
                <textarea wire:model="terms" rows="3" maxlength="2000" class="mt-1 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                @error('terms')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-xs font-bold text-txt">{{ __('Automatic reply (optional)') }}</span>
                <textarea wire:model="autoReply" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"></textarea>
                @error('autoReply')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror
            </label>
            <label class="flex items-start gap-2 text-xs leading-relaxed text-muted">
                <input type="checkbox" wire:model="requiresVerifiedCounterparty" class="mt-0.5 rounded border-line text-primary focus:ring-primary">
                <span>{{ __('Only accept identity-verified buyers') }}</span>
            </label>
            <x-ui.alert variant="warning">
                {{ __('Never share card codes outside the order. The buyer pays first, and the card details remain encrypted until the buyer reveals them.') }}
            </x-ui.alert>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:opacity-50">
                {{ __('Submit offer for review') }}
            </button>
        </form>
    @endif

    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-extrabold text-txt">{{ __('Your offers') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Pause or close active offers here. Closed offers cannot be reopened.') }}</p>
        </div>
        @forelse ($merchantOffers as $offer)
            <article wire:key="merchant-gift-card-offer-{{ $offer->id }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-surface p-4 shadow-soft">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-line bg-surface-2">
                        @if ($offer->brand->display['url'])
                            <img src="{{ $offer->brand->display['url'] }}" alt="" class="size-7 object-contain" loading="lazy">
                        @else
                            <x-heroicon-o-gift class="size-5 text-muted" aria-hidden="true" />
                        @endif
                    </span>
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-extrabold text-txt">{{ $offer->brand->name }} · {{ $offer->card_currency }}</h3>
                        <p class="mt-0.5 text-xs text-muted">{{ \App\Support\Marketplace\MoneyFormatter::format($offer->rate, $offer->pay_currency) }} / {{ $offer->card_currency }} · {{ \App\Support\Marketplace\MoneyFormatter::format($offer->available_amount, $offer->card_currency) }} {{ __('available') }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-extrabold ring-1
                            @class([
                                'bg-success/10 text-success ring-success/20' => $offer->status === \App\Enums\GiftCardOfferStatus::Active,
                                'bg-warning/10 text-warning ring-warning/20' => $offer->status === \App\Enums\GiftCardOfferStatus::PendingReview,
                                'bg-surface-2 text-muted ring-line' => ! in_array($offer->status, [\App\Enums\GiftCardOfferStatus::Active, \App\Enums\GiftCardOfferStatus::PendingReview], true),
                            ])">{{ $offer->status->label() }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($offer->status === \App\Enums\GiftCardOfferStatus::Active)
                        <button type="button" wire:click="updateStatus({{ $offer->id }}, 'paused')" class="min-h-10 rounded-lg border border-line px-3 text-xs font-bold text-txt transition hover:bg-surface-2">{{ __('Pause') }}</button>
                        <button type="button" wire:click="updateStatus({{ $offer->id }}, 'closed')" wire:confirm="{{ __('Close this offer permanently?') }}" class="min-h-10 rounded-lg border border-danger/20 px-3 text-xs font-bold text-danger transition hover:bg-danger/5">{{ __('Close') }}</button>
                    @elseif ($offer->status === \App\Enums\GiftCardOfferStatus::Paused)
                        <button type="button" wire:click="updateStatus({{ $offer->id }}, 'active')" class="min-h-10 rounded-lg bg-primary px-3 text-xs font-bold text-primary-foreground">{{ __('Resume') }}</button>
                        <button type="button" wire:click="updateStatus({{ $offer->id }}, 'closed')" wire:confirm="{{ __('Close this offer permanently?') }}" class="min-h-10 rounded-lg border border-danger/20 px-3 text-xs font-bold text-danger transition hover:bg-danger/5">{{ __('Close') }}</button>
                    @endif
                </div>
            </article>
        @empty
            <x-ui.empty-state
                icon="gift"
                :title="__('No gift-card offers yet')"
                :text="__('Create an offer to start building your gift-card listings.')"
                compact
            />
        @endforelse
        <div>{{ $merchantOffers->links() }}</div>
    </section>
</section>
