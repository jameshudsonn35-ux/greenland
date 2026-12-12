<?php

namespace App\Services\GiftCards;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Enums\GiftCardType;
use App\Enums\KycSubjectType;
use App\Enums\SellerFeatureKey;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Exceptions\GiftCardTradeException;
use App\Models\Currency;
use App\Models\GiftCardBrand;
use App\Models\GiftCardOffer;
use App\Models\SellerEntitlement;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class GiftCardOfferService
{
    /**
     * @param  array{
     *     brand_slug: string,
     *     card_type: string,
     *     card_currency: string,
     *     card_region: ?string,
     *     pay_currency: string,
     *     rate: string,
     *     amount: string,
     *     min_amount: ?string,
     *     max_amount: ?string,
     *     payment_window_minutes: int,
     *     terms: ?string,
     *     auto_reply: ?string,
     *     requires_verified_counterparty: bool
     * } $data
     */
    public function create(User $seller, array $data): GiftCardOffer
    {
        return DB::transaction(function () use ($seller, $data): GiftCardOffer {
            if ($this->paidGiftCardSubscription($seller, lock: true) === null) {
                throw GiftCardTradeException::paidSubscriptionRequired();
            }

            if ($this->sellerVerificationIsRequired($seller)) {
                throw GiftCardTradeException::sellerVerificationRequired();
            }

            $brand = GiftCardBrand::query()
                ->where('slug', $data['brand_slug'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $cardType = GiftCardType::tryFrom($data['card_type']);
            $cardCurrency = strtoupper($data['card_currency']);
            $payCurrency = strtoupper($data['pay_currency']);

            if ($brand === null
                || $cardType === null
                || ! Currency::query()->where('code', $cardCurrency)->where('is_active', true)->exists()
                || ! $this->brandSupports($brand, $cardCurrency, $cardType->value)
                || ! $this->payCurrencyIsAvailable($payCurrency)) {
                throw GiftCardTradeException::unavailable();
            }

            try {
                $rate = MoneyMath::decimal($data['rate']);
                $total = MoneyMath::decimal($data['amount']);
                $minimum = MoneyMath::decimal($data['min_amount'] ?: '0');
                $maximum = filled($data['max_amount']) ? MoneyMath::decimal($data['max_amount']) : null;
            } catch (InvalidArgumentException) {
                throw GiftCardTradeException::invalidAmount();
            }

            if ($rate->isZero()
                || $total->isZero()
                || $minimum->isNegative()
                || $minimum->isGreaterThan($total)
                || ! $this->hasPrecision($data['rate'], 8)
                || ! $this->hasPrecision($data['amount'], MoneyFormatter::currency($cardCurrency)->decimals)
                || ($data['min_amount'] !== null && ! $this->hasPrecision($data['min_amount'], MoneyFormatter::currency($cardCurrency)->decimals))
                || ($maximum !== null && ! $this->hasPrecision($data['max_amount'], MoneyFormatter::currency($cardCurrency)->decimals))
                || ($maximum !== null && ($maximum->isLessThan($minimum) || $maximum->isZero()))) {
                throw GiftCardTradeException::invalidAmount();
            }

            return GiftCardOffer::query()->create([
                'user_id' => $seller->getKey(),
                'gift_card_brand_id' => $brand->getKey(),
                'type' => GiftCardOfferType::Sell,
                'card_type' => $cardType,
                'card_currency' => $cardCurrency,
                'card_region' => filled($data['card_region']) ? trim((string) $data['card_region']) : null,
                'pay_currency' => $payCurrency,
                'rate' => (string) $rate,
                'total_amount' => (string) $total,
                'available_amount' => (string) $total,
                'reserved_amount' => '0',
                'sold_amount' => '0',
                'min_amount' => (string) $minimum,
                'max_amount' => $maximum !== null ? (string) $maximum : null,
                'payment_window_minutes' => $data['payment_window_minutes'],
                'terms' => filled($data['terms']) ? trim((string) $data['terms']) : null,
                'auto_reply' => filled($data['auto_reply']) ? trim((string) $data['auto_reply']) : null,
                'requires_verified_counterparty' => $data['requires_verified_counterparty'],
                'status' => GiftCardOfferStatus::PendingReview,
            ]);
        }, attempts: 3);
    }

    public function setStatus(User $seller, int $offerId, string $nextStatus): GiftCardOffer
    {
        return DB::transaction(function () use ($seller, $offerId, $nextStatus): GiftCardOffer {
            $offer = GiftCardOffer::query()
                ->where('user_id', $seller->getKey())
                ->lockForUpdate()
                ->findOrFail($offerId);
            $status = GiftCardOfferStatus::tryFrom($nextStatus);

            if (! in_array($status, [GiftCardOfferStatus::Active, GiftCardOfferStatus::Paused, GiftCardOfferStatus::Closed], true)) {
                throw GiftCardTradeException::invalidState();
            }

            if ($offer->status === GiftCardOfferStatus::Closed) {
                throw GiftCardTradeException::invalidState();
            }

            if ($status === GiftCardOfferStatus::Active && $this->sellerVerificationIsRequired($seller)) {
                throw GiftCardTradeException::sellerVerificationRequired();
            }

            if ($status === GiftCardOfferStatus::Active && (
                $this->paidGiftCardSubscription($seller, lock: true) === null
                || MoneyMath::decimal($offer->available_amount)->isZero()
                || MoneyMath::decimal($offer->available_amount)->isNegative()
                || ! $offer->brand()->where('is_active', true)->exists()
            )) {
                throw GiftCardTradeException::invalidState();
            }

            $offer->forceFill([
                'status' => $status,
                'closed_at' => $status === GiftCardOfferStatus::Closed ? now() : null,
            ])->save();

            return $offer->refresh();
        }, attempts: 3);
    }

    public function hasPaidGiftCardListingsAccess(User $seller): bool
    {
        return $this->paidGiftCardSubscription($seller) !== null;
    }

    private function sellerVerificationIsRequired(User $seller): bool
    {
        return setting_bool('merchant_requires_kyc', true)
            && ! $seller->hasCurrentKycVerification(KycSubjectType::Business);
    }

    private function paidGiftCardSubscription(User $seller, bool $lock = false): ?SellerPlanSubscription
    {
        $now = now();
        $subscriptions = SellerPlanSubscription::query()
            ->with(['plan.features'])
            ->where('user_id', $seller->getKey())
            ->where('amount', '>', 0)
            ->where(function ($query) use ($now): void {
                $query->where(function ($active) use ($now): void {
                    $active->where('status', SellerPlanSubscriptionStatus::Active->value)
                        ->where(fn ($period) => $period
                            ->whereNull('current_period_end')
                            ->orWhere('current_period_end', '>', $now));
                })->orWhere(function ($grace) use ($now): void {
                    $grace->where('status', SellerPlanSubscriptionStatus::Grace->value)
                        ->where('grace_ends_at', '>', $now);
                });
            })
            ->orderByDesc('id');

        if ($lock) {
            $subscriptions->lockForUpdate();
        }

        foreach ($subscriptions->get() as $subscription) {
            $feature = $subscription->plan?->features
                ->firstWhere('feature_key', SellerFeatureKey::GiftCardListings->value);

            if (! $feature?->bool_value) {
                continue;
            }

            $entitlementQuery = SellerEntitlement::query()
                ->where('user_id', $seller->getKey())
                ->where('seller_plan_subscription_id', $subscription->getKey())
                ->where('feature_key', SellerFeatureKey::GiftCardListings->value);

            if ($lock) {
                $entitlementQuery->lockForUpdate();
            }

            $entitlement = $entitlementQuery->first();

            if ($entitlement !== null
                && (($entitlement->expires_at !== null && $entitlement->expires_at->isPast())
                    || (! $entitlement->bool_value && ! $entitlement->is_unlimited && (int) $entitlement->limit_value < 1))) {
                continue;
            }

            return $subscription;
        }

        return null;
    }

    private function brandSupports(GiftCardBrand $brand, string $currency, string $type): bool
    {
        $currencies = $brand->supported_currencies;
        $types = $brand->supported_types;

        return (! is_array($currencies) || $currencies === [] || in_array($currency, $currencies, true))
            && (! is_array($types) || $types === [] || in_array($type, $types, true));
    }

    private function payCurrencyIsAvailable(string $currency): bool
    {
        return Currency::query()
            ->where('code', $currency)
            ->where('is_active', true)
            ->whereHas('settings', fn ($query) => $query
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('enabled_for_seller_earnings', true)
                ->where('in_maintenance', false))
            ->exists();
    }

    private function hasPrecision(string $amount, int $scale): bool
    {
        if (preg_match('/^\d{1,24}(?:\.(\d+))?$/', trim($amount), $matches) !== 1) {
            return false;
        }

        return mb_strlen($matches[1] ?? '') <= $scale;
    }
}
