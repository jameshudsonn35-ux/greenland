<?php

namespace App\Services\P2p;

use App\Enums\P2pAdStatus;
use App\Enums\P2pMerchantStatus;
use App\Enums\P2pPriceType;
use App\Enums\SellerFeatureKey;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Exceptions\P2pTradeException;
use App\Models\Currency;
use App\Models\P2pAd;
use App\Models\P2pAssetNetwork;
use App\Models\P2pMerchant;
use App\Models\SellerEntitlement;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use App\Support\P2p\P2pAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class P2pAdService
{
    public function __construct(private readonly P2pGate $gate) {}

    /**
     * @param array{
     *     asset_id: int,
     *     asset_network_id: int,
     *     fiat_currency: string,
     *     price: string,
     *     total_qty: string,
     *     min_fiat_amount: string,
     *     max_fiat_amount: string,
     *     fulfil_minutes: int,
     *     terms: ?string,
     *     require_verified_buyer: bool
     * } $data
     */
    public function create(User $seller, array $data): P2pAd
    {
        return DB::transaction(function () use ($seller, $data): P2pAd {
            $merchant = P2pMerchant::query()
                ->where('user_id', $seller->getKey())
                ->lockForUpdate()
                ->first();

            if ($merchant === null
                || $merchant->status !== P2pMerchantStatus::Approved
                || $merchant->terms_accepted_at === null
                || ! $this->gate->tradingIsOpen()) {
                throw P2pTradeException::notAuthorized();
            }

            if ($this->paidP2pSubscription($seller, lock: true) === null) {
                throw P2pTradeException::paidSubscriptionRequired();
            }

            $assetNetwork = P2pAssetNetwork::query()
                ->with(['asset', 'network'])
                ->whereKey($data['asset_network_id'])
                ->where('p2p_asset_id', $data['asset_id'])
                ->where('is_active', true)
                ->whereHas('asset', fn ($query) => $query->where('is_active', true))
                ->whereHas('network', fn ($query) => $query->where('is_active', true))
                ->lockForUpdate()
                ->first();
            $currency = Currency::query()
                ->where('code', strtoupper($data['fiat_currency']))
                ->where('is_active', true)
                ->first();

            if ($assetNetwork === null || $currency === null || ! $this->gate->currencyIsAvailable($data['fiat_currency'])) {
                throw P2pTradeException::unavailable();
            }

            try {
                $price = P2pAmount::decimal($data['price']);
                $quantity = P2pAmount::decimal($data['total_qty']);
                $minimumFiat = P2pAmount::decimal($data['min_fiat_amount']);
                $maximumFiat = P2pAmount::decimal($data['max_fiat_amount']);
            } catch (InvalidArgumentException) {
                throw P2pTradeException::invalidAmount();
            }

            $this->assertPrecision($data['price'], 8);
            $this->assertPrecision($data['total_qty'], (int) $assetNetwork->asset->decimals);
            $this->assertPrecision($data['min_fiat_amount'], (int) $currency->decimal_places);
            $this->assertPrecision($data['max_fiat_amount'], (int) $currency->decimal_places);

            if ($price->isZero()
                || $quantity->isZero()
                || $minimumFiat->isZero()
                || $maximumFiat->isLessThan($minimumFiat)
                || ! \in_array($data['fulfil_minutes'], [5, 10, 15, 20, 30, 60, 120], true)) {
                throw P2pTradeException::invalidRequest();
            }

            $assetMinimum = P2pAmount::decimal($assetNetwork->min_amount);
            $assetMinQty = P2pAmount::decimal($assetNetwork->asset->min_qty);
            $assetMaxQty = P2pAmount::decimal($assetNetwork->asset->max_qty);
            $minimumAllowedQty = $assetMinimum->isGreaterThan($assetMinQty) ? $assetMinimum : $assetMinQty;

            if ($quantity->isLessThan($minimumAllowedQty)
                || (! $assetMaxQty->isZero() && $quantity->isGreaterThan($assetMaxQty))
                || $quantity->multipliedBy($price)->isLessThan($minimumFiat)) {
                throw P2pTradeException::invalidAmount();
            }

            $reference = 'P2P'.Str::upper(Str::random(10));

            return P2pAd::query()->create([
                'reference' => $reference,
                'user_id' => $seller->getKey(),
                'side' => 'sell',
                'p2p_asset_id' => $assetNetwork->p2p_asset_id,
                'p2p_network_id' => $assetNetwork->p2p_network_id,
                'p2p_asset_network_id' => $assetNetwork->getKey(),
                'fiat_currency' => $currency->code,
                'price_type' => P2pPriceType::Fixed,
                'price' => (string) $price,
                'total_qty' => (string) $quantity,
                'reserved_qty' => '0',
                'sold_qty' => '0',
                'min_fiat_amount' => (string) $minimumFiat,
                'max_fiat_amount' => (string) $maximumFiat,
                'fulfil_minutes' => $data['fulfil_minutes'],
                'terms' => $data['terms'],
                'require_verified_buyer' => $data['require_verified_buyer'],
                'status' => P2pAdStatus::Active,
                'published_at' => now(),
            ]);
        }, attempts: 3);
    }

    public function setStatus(User $seller, int $adId, string $nextStatus): P2pAd
    {
        return DB::transaction(function () use ($seller, $adId, $nextStatus): P2pAd {
            $ad = P2pAd::query()->lockForUpdate()->findOrFail($adId);

            if ((int) $ad->user_id !== (int) $seller->getKey()) {
                throw P2pTradeException::notAuthorized();
            }

            $status = P2pAdStatus::tryFrom($nextStatus);

            if (! \in_array($status, [P2pAdStatus::Active, P2pAdStatus::Paused, P2pAdStatus::Closed], true)) {
                throw P2pTradeException::invalidRequest();
            }

            if ($ad->status === P2pAdStatus::Closed && $status !== P2pAdStatus::Closed) {
                throw P2pTradeException::invalidState();
            }

            if ($status === P2pAdStatus::Active) {
                if ($this->paidP2pSubscription($seller, lock: true) === null) {
                    throw P2pTradeException::paidSubscriptionRequired();
                }

                $merchant = P2pMerchant::query()
                    ->where('user_id', $seller->getKey())
                    ->where('status', P2pMerchantStatus::Approved)
                    ->whereNotNull('terms_accepted_at')
                    ->first();
                $assetNetwork = P2pAssetNetwork::query()
                    ->whereKey($ad->p2p_asset_network_id)
                    ->where('is_active', true)
                    ->whereHas('asset', fn ($query) => $query->where('is_active', true))
                    ->whereHas('network', fn ($query) => $query->where('is_active', true))
                    ->first();

                if ($merchant === null
                    || $assetNetwork === null
                    || ! $this->gate->tradingIsOpen()
                    || ! $this->gate->currencyIsAvailable($ad->fiat_currency)) {
                    throw P2pTradeException::tradingClosed();
                }

                $available = P2pAmount::decimal($ad->total_qty)
                    ->minus(P2pAmount::decimal($ad->reserved_qty))
                    ->minus(P2pAmount::decimal($ad->sold_qty));

                if ($available->isZero()
                    || $available->multipliedBy(P2pAmount::decimal($ad->price))
                        ->isLessThan(P2pAmount::decimal($ad->min_fiat_amount))) {
                    throw P2pTradeException::insufficientInventory();
                }
            }

            $ad->forceFill([
                'status' => $status,
                'published_at' => $status === P2pAdStatus::Active ? now() : $ad->published_at,
                'closed_at' => $status === P2pAdStatus::Closed ? now() : null,
            ])->save();

            return $ad->refresh();
        }, attempts: 3);
    }

    private function assertPrecision(string $amount, int $scale): void
    {
        if (preg_match('/^\d+(?:\.(\d+))?$/', trim($amount), $matches) !== 1
            || \strlen($matches[1] ?? '') > $scale) {
            throw P2pTradeException::invalidAmount();
        }
    }

    public function hasPaidP2pListingsAccess(User $seller): bool
    {
        return $this->paidP2pSubscription($seller) !== null;
    }

    private function paidP2pSubscription(User $seller, bool $lock = false): ?SellerPlanSubscription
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
            if (! $subscription->grantsAccess()) {
                continue;
            }

            $planFeature = $subscription->plan?->features
                ->firstWhere('feature_key', SellerFeatureKey::P2pListings->value);

            if (! $planFeature?->bool_value) {
                continue;
            }

            $entitlementQuery = SellerEntitlement::query()
                ->where('user_id', $seller->getKey())
                ->where('seller_plan_subscription_id', $subscription->getKey())
                ->where('feature_key', SellerFeatureKey::P2pListings->value);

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
}
