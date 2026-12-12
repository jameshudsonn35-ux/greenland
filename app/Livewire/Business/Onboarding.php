<?php

namespace App\Livewire\Business;

use App\Enums\KycSubjectType;
use App\Enums\SellerBillingCycle;
use App\Enums\WalletAccountType;
use App\Exceptions\BusinessPlanPaymentException;
use App\Models\Country;
use App\Models\Currency;
use App\Models\SellerPlanPrice;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Business\BusinessPlanSubscriptionService;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Business onboarding'])]
class Onboarding extends Component
{
    public string $step = 'intro';

    public string $billingCycle = 'monthly';

    public string $currencyCode = '';

    public ?int $selectedPriceId = null;

    public string $store_name = '';

    public string $slug = '';

    public string $tagline = '';

    public string $bio = '';

    public string $country_code = '';

    public string $support_hours = '';

    public string $announcement = '';

    public string $policies = '';

    public bool $slugManuallyEdited = false;

    public function mount(): void
    {
        $user = $this->currentUser();
        $profile = $user->sellerProfile()->first();
        $storeSlug = Str::limit(Str::slug($user->name), 100, '');
        $storeSlug = ($storeSlug !== '' ? $storeSlug : 'store').'-'.$user->getKey();

        $this->store_name = (string) ($profile->store_name ?? $user->name);
        $this->slug = (string) ($profile->slug ?? $storeSlug);
        $this->tagline = (string) ($profile->tagline ?? '');
        $this->bio = (string) ($profile->bio ?? '');
        $this->country_code = (string) ($profile->country_code ?? '');
        $this->support_hours = (string) ($profile->support_hours ?? '');
        $this->announcement = (string) ($profile->announcement ?? '');
        $this->policies = (string) ($profile->policies ?? '');

        $this->step = $this->nextStep($user);

        if ($this->step === 'ready') {
            $this->redirectRoute('seller.dashboard', navigate: true);
        }

        $this->setDefaultCurrency();
    }

    public function beginPlans(): void
    {
        if ($this->currentUser()->activeSellerSubscription() !== null) {
            $this->step = $this->currentUser()->sellerProfile()->exists() ? 'verify' : 'store';

            return;
        }

        $this->step = 'plans';
    }

    public function setBillingCycle(string $cycle): void
    {
        if (SellerBillingCycle::tryFrom($cycle) === null) {
            $this->addError('plan', __('Choose a valid billing interval.'));

            return;
        }

        $this->billingCycle = $cycle;
        $this->clearPlanSelection();
    }

    public function setCurrency(string $currencyCode): void
    {
        $currencyCode = strtoupper(trim($currencyCode));

        if (! $this->eligiblePlanPricesQuery()->where('currency_code', $currencyCode)->exists()) {
            $this->clearPlanSelection();
            $this->setDefaultCurrency();
            $this->addError('plan', __('Choose a currency with an available seller plan.'));

            return;
        }

        $this->currencyCode = $currencyCode;
        $this->clearPlanSelection();
    }

    public function updatedCurrencyCode(string $currencyCode): void
    {
        $this->setCurrency($currencyCode);
    }

    public function choosePrice(int $priceId): void
    {
        if ($this->currentUser()->activeSellerSubscription() !== null) {
            $this->step = $this->currentUser()->sellerProfile()->exists() ? 'verify' : 'store';

            return;
        }

        $available = $this->eligiblePlanPricesQuery()
            ->where('billing_cycle', $this->billingCycle)
            ->where('currency_code', $this->currencyCode)
            ->whereKey($priceId)
            ->exists();

        if (! $available) {
            $this->addError('plan', __('This plan price is no longer available. Please refresh and choose another option.'));

            return;
        }

        $this->resetValidation('plan');
        $this->selectedPriceId = $priceId;
    }

    public function closeConfirmation(): void
    {
        $this->selectedPriceId = null;
        $this->resetValidation('pay');
    }

    public function pay(BusinessPlanSubscriptionService $subscriptions): void
    {
        if ($this->selectedPriceId === null) {
            $this->addError('pay', __('Choose a seller plan before continuing.'));

            return;
        }

        try {
            $subscriptions->purchase($this->currentUser(), $this->selectedPriceId);
        } catch (BusinessPlanPaymentException $exception) {
            $this->addError('pay', $exception->getMessage());

            return;
        }

        $this->resetValidation();
        $this->selectedPriceId = null;
        $this->step = $this->currentUser()->sellerProfile()->exists() ? 'verify' : 'store';
    }

    public function updatedStoreName(string $value): void
    {
        if (! $this->slugManuallyEdited) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugManuallyEdited = true;
    }

    public function saveStore(): void
    {
        $user = $this->currentUser();

        if ($user->activeSellerSubscription() === null) {
            $this->step = 'intro';
            $this->addError('store', __('Choose and pay for a seller plan before setting up your store.'));

            return;
        }

        if ($user->sellerProfile()->exists()) {
            $this->step = $this->hasApprovedKyc($user) ? 'ready' : 'verify';

            if ($this->step === 'ready') {
                $this->redirectRoute('seller.dashboard', navigate: true);
            }

            return;
        }

        $existing = SellerProfile::withTrashed()
            ->where('user_id', $user->getKey())
            ->first();

        $validated = $this->validate([
            'store_name' => ['required', 'string', 'max:60'],
            'slug' => [
                'required',
                'string',
                'regex:/\A[a-z0-9][a-z0-9-]{0,119}\z/',
                'max:120',
                Rule::unique('seller_profiles', 'slug')->ignore($existing?->getKey()),
            ],
            'tagline' => ['nullable', 'string', 'max:90'],
            'bio' => ['nullable', 'string', 'max:600'],
            'country_code' => [
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'iso2')
                    ->where('is_active', true)
                    ->where('allow_selling', true)
                    ->where(fn (QueryBuilder $query): QueryBuilder => $query
                        ->where('risk_level', '!=', 'blocked')),
            ],
            'support_hours' => ['nullable', 'string', 'max:80'],
            'announcement' => ['nullable', 'string', 'max:200'],
            'policies' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $profile = SellerProfile::withTrashed()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($profile !== null) {
                $profile->restore();
                $profile->forceFill($validated)->save();
            } else {
                $user->sellerProfile()->create($validated);
            }

            $user->forceFill(['is_seller' => true])->save();
        });

        $this->resetValidation();
        $this->step = $this->hasApprovedKyc($user) ? 'ready' : 'verify';

        if ($this->step === 'ready') {
            $this->redirectRoute('seller.dashboard', navigate: true);
        }
    }

    public function skipVerification(): void
    {
        $user = $this->currentUser();

        if ($user->activeSellerSubscription() === null || ! $user->sellerProfile()->exists()) {
            $this->step = $user->activeSellerSubscription() === null ? 'intro' : 'store';
            $this->addError('verify', __('Complete your plan and store setup before opening the business dashboard.'));

            return;
        }

        $this->redirectRoute('seller.dashboard', navigate: true);
    }

    public function render(): View
    {
        $user = $this->currentUser();
        $currencyCodes = $this->eligiblePlanPricesQuery()
            ->select('currency_code')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code');
        $currencies = Currency::query()
            ->whereIn('code', $currencyCodes)
            ->orderBy('sort_order')
            ->get(['code', 'name', 'symbol', 'decimal_places']);
        $walletBalances = WalletAccount::query()
            ->from('wallet_accounts as account')
            ->leftJoin('wallet_ledger_entries as entry', 'entry.wallet_account_id', '=', 'account.id')
            ->where('account.owner_type', $user->getMorphClass())
            ->where('account.owner_id', $user->getKey())
            ->where('account.type', WalletAccountType::UserAvailable->value)
            ->where('account.status', 'active')
            ->whereIn('account.currency_code', $currencyCodes)
            ->selectRaw('account.currency_code, COALESCE(SUM(entry.credit), 0) - COALESCE(SUM(entry.debit), 0) AS ledger_balance')
            ->groupBy('account.currency_code')
            ->get()
            ->mapWithKeys(fn (WalletAccount $account): array => [
                $account->currency_code => MoneyMath::normalize($account->ledger_balance),
            ]);
        $prices = collect();
        $selectedPrice = null;

        if ($this->step === 'plans' && $this->currencyCode !== '') {
            $prices = $this->eligiblePlanPricesQuery()
                ->where('billing_cycle', $this->billingCycle)
                ->where('currency_code', $this->currencyCode)
                ->with(['plan.features', 'currency'])
                ->orderByDesc('id')
                ->get()
                ->unique('seller_plan_id')
                ->sortBy(fn (SellerPlanPrice $price): string => sprintf(
                    '%05d-%010d',
                    $price->plan->sort_order,
                    $price->plan->getKey(),
                ))
                ->values();
        }

        if ($this->selectedPriceId !== null) {
            $selectedPrice = $this->eligiblePlanPricesQuery()
                ->with(['plan', 'currency'])
                ->whereKey($this->selectedPriceId)
                ->first();
        }
        $selectedBalance = (string) ($selectedPrice === null
            ? '0'
            : ($walletBalances[$selectedPrice->currency_code] ?? '0'));
        $selectedSufficient = $selectedPrice !== null
            && MoneyMath::decimal($selectedBalance)->compareTo(MoneyMath::normalize($selectedPrice->amount)) >= 0;

        return view('livewire.business.onboarding', [
            'intro' => (array) config('greenland.business_onboarding', []),
            'prices' => $prices,
            'selectedPrice' => $selectedPrice,
            'selectedBalance' => $selectedBalance,
            'selectedSufficient' => $selectedSufficient,
            'currencies' => $currencies,
            'walletBalances' => $walletBalances,
            'countries' => Country::query()
                ->active()
                ->where('allow_selling', true)
                ->orderBy('name')
                ->get(['iso2', 'name']),
            'subscription' => $user->activeSellerSubscription(),
            'kycApproved' => $this->hasApprovedKyc($user),
        ]);
    }

    /** @return Builder<SellerPlanPrice> */
    private function eligiblePlanPricesQuery(): Builder
    {
        $now = now();
        $query = SellerPlanPrice::query();

        if (! setting_bool('payments.wallet_enabled', false)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('effective_from')
                ->orWhere('effective_from', '<=', $now))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('effective_to')
                ->orWhere('effective_to', '>', $now))
            ->whereHas('plan', fn (Builder $query): Builder => $query
                ->where('is_active', true)
                ->where('is_public', true))
            ->whereHas('currency', fn (Builder $query): Builder => $query
                ->where('is_active', true))
            ->whereHas('currency.settings', fn (Builder $query): Builder => $query
                ->where('enabled_for_checkout', true)
                ->where('in_maintenance', false));
    }

    private function setDefaultCurrency(): void
    {
        $currencyCodes = $this->eligiblePlanPricesQuery()
            ->select('currency_code')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->all();
        $preferredCurrency = strtoupper((string) $this->currentUser()->display_currency);

        $this->currencyCode = in_array($preferredCurrency, $currencyCodes, true)
            ? $preferredCurrency
            : (string) ($currencyCodes[0] ?? '');
    }

    private function clearPlanSelection(): void
    {
        $this->selectedPriceId = null;
        $this->resetValidation();
    }

    private function nextStep(User $user): string
    {
        if ($user->activeSellerSubscription() === null) {
            return 'intro';
        }

        if (! $user->sellerProfile()->exists()) {
            return 'store';
        }

        return $this->hasApprovedKyc($user) ? 'ready' : 'verify';
    }

    private function hasApprovedKyc(User $user): bool
    {
        return $user->hasCurrentKycVerification(KycSubjectType::Business);
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
