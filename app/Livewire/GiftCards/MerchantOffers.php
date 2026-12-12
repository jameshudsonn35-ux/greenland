<?php

namespace App\Livewire\GiftCards;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardType;
use App\Enums\KycSubjectType;
use App\Exceptions\GiftCardTradeException;
use App\Models\Currency;
use App\Models\GiftCardBrand;
use App\Models\GiftCardOffer;
use App\Models\User;
use App\Services\GiftCards\GiftCardOfferService;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Gift-card offers'])]
final class MerchantOffers extends Component
{
    use WithPagination;

    public string $brandSlug = '';

    public string $cardType = 'ecode';

    public string $cardCurrency = '';

    public string $cardRegion = '';

    public string $payCurrency = '';

    public string $rate = '';

    public string $amount = '';

    public string $minAmount = '';

    public string $maxAmount = '';

    public int $paymentWindowMinutes = 30;

    public string $terms = '';

    public string $autoReply = '';

    public bool $requiresVerifiedCounterparty = false;

    public string $notice = '';

    public function createOffer(GiftCardOfferService $offers): void
    {
        $seller = Auth::user();

        if (! $seller instanceof User) {
            abort(403);
        }

        $validated = $this->validate([
            'brandSlug' => ['required', 'string', 'max:150'],
            'cardType' => ['required', 'in:ecode,digital,physical'],
            'cardCurrency' => ['required', 'string', 'size:3', 'alpha'],
            'cardRegion' => ['nullable', 'string', 'max:64'],
            'payCurrency' => ['required', 'string', 'size:3', 'alpha'],
            'rate' => ['required', 'string', 'max:40', 'regex:/^\d{1,24}(?:\.\d{1,12})?$/'],
            'amount' => ['required', 'string', 'max:40', 'regex:/^\d{1,24}(?:\.\d{1,12})?$/'],
            'minAmount' => ['nullable', 'string', 'max:40', 'regex:/^\d{1,24}(?:\.\d{1,12})?$/'],
            'maxAmount' => ['nullable', 'string', 'max:40', 'regex:/^\d{1,24}(?:\.\d{1,12})?$/'],
            'paymentWindowMinutes' => ['required', 'integer', 'between:5,120'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'autoReply' => ['nullable', 'string', 'max:1000'],
            'requiresVerifiedCounterparty' => ['boolean'],
        ]);

        try {
            $offers->create($seller, [
                'brand_slug' => $validated['brandSlug'],
                'card_type' => $validated['cardType'],
                'card_currency' => strtoupper($validated['cardCurrency']),
                'card_region' => $validated['cardRegion'] ?: null,
                'pay_currency' => strtoupper($validated['payCurrency']),
                'rate' => $validated['rate'],
                'amount' => $validated['amount'],
                'min_amount' => $validated['minAmount'] ?: null,
                'max_amount' => $validated['maxAmount'] ?: null,
                'payment_window_minutes' => $validated['paymentWindowMinutes'],
                'terms' => $validated['terms'] ?: null,
                'auto_reply' => $validated['autoReply'] ?: null,
                'requires_verified_counterparty' => $validated['requiresVerifiedCounterparty'],
            ]);
        } catch (GiftCardTradeException $exception) {
            $this->addError('offer', $exception->getMessage());

            return;
        }

        $this->reset([
            'rate',
            'amount',
            'minAmount',
            'maxAmount',
            'cardRegion',
            'terms',
            'autoReply',
            'requiresVerifiedCounterparty',
        ]);
        $this->cardType = 'ecode';
        $this->paymentWindowMinutes = 30;
        $this->notice = __('Your offer was submitted for review.');
        $this->resetPage();
    }

    public function updateStatus(int $offerId, string $status, GiftCardOfferService $offers): void
    {
        $seller = Auth::user();

        if (! $seller instanceof User) {
            abort(403);
        }

        try {
            $offers->setStatus($seller, $offerId, $status);
            $this->notice = __('Offer status updated.');
        } catch (GiftCardTradeException $exception) {
            $this->addError('status', $exception->getMessage());
        }
    }

    public function render(GiftCardOfferService $offers, OrderPaymentHandler $payments): View
    {
        $seller = Auth::user();
        $requiresSellerVerification = $seller instanceof User
            && setting_bool('merchant_requires_kyc', true)
            && ! $seller->hasCurrentKycVerification(KycSubjectType::Business);
        $canPost = $seller instanceof User
            && $offers->hasPaidGiftCardListingsAccess($seller)
            && ! $requiresSellerVerification
            && $payments->isAvailable()
            && setting_bool('payments.checkout_enabled', false);

        return view('livewire.gift-cards.merchant-offers', [
            'brands' => GiftCardBrand::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
            'cardCurrencies' => Currency::query()->where('is_active', true)->orderBy('code')->get(['code']),
            'payCurrencies' => Currency::query()
                ->where('is_active', true)
                ->whereHas('settings', fn ($query) => $query
                    ->where('enabled_for_checkout', true)
                    ->where('enabled_for_refunds', true)
                    ->where('enabled_for_seller_earnings', true)
                    ->where('in_maintenance', false))
                ->orderBy('code')
                ->get(['code']),
            'cardTypes' => GiftCardType::cases(),
            'merchantOffers' => $seller instanceof User
                ? GiftCardOffer::query()->with('brand')->where('user_id', $seller->getKey())->latest('id')->paginate(10)
                : GiftCardOffer::query()->whereRaw('1 = 0')->paginate(10),
            'hasPaidListingsAccess' => $seller instanceof User && $offers->hasPaidGiftCardListingsAccess($seller),
            'requiresSellerVerification' => $requiresSellerVerification,
            'canPost' => $canPost,
            'offerStatuses' => GiftCardOfferStatus::cases(),
        ]);
    }
}
