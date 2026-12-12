<?php

namespace App\Services\Proxies;

use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Enums\ProxyAuthMethod;
use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyProtocol;
use App\Enums\ProxyRestrictionType;
use App\Exceptions\ProxyPurchaseException;
use App\Jobs\Proxies\ProvisionProxyOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderOrderAttempt;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderEvent;
use App\Models\ProxyProduct;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Services\Providers\Proxies\Data\ProxyProviderCapabilities;
use App\Services\Providers\Proxies\ProxyProviderManager;
use App\Services\Providers\Proxies\ProxyProviderNotConfiguredException;
use App\Support\Marketplace\JsonColumn;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ProxyPurchaseService
{
    /** @var array<string, ProxyProviderCapabilities|null> */
    private array $capabilities = [];

    public function __construct(
        private readonly OrderPaymentHandler $payments,
        private readonly ProxyPricing $pricing,
        private readonly ProxyRestrictionResolver $restrictions,
        private readonly ProxyProviderManager $providers,
    ) {}

    public function checkoutIsOpen(): bool
    {
        return setting_bool('services.proxies.enabled', false)
            && setting_bool('payments.checkout_enabled', false)
            && $this->payments->isAvailable()
            && ! setting_bool('tax.enabled', false);
    }

    public function supportsProduct(ProxyProduct $product): bool
    {
        if (! array_key_exists($product->provider_api, $this->capabilities)) {
            try {
                $this->capabilities[$product->provider_api] = $this->providers->for($product->provider_api)->capabilities();
            } catch (ProxyProviderNotConfiguredException) {
                $this->capabilities[$product->provider_api] = null;
            }
        }

        $capabilities = $this->capabilities[$product->provider_api];

        if ($capabilities === null) {
            return false;
        }

        return in_array($product->proxy_type, $capabilities->proxyTypes, true)
            && in_array($product->pricing_model, $capabilities->pricingModels, true)
            && $this->isSubset($product->protocols ?? [], $capabilities->protocols)
            && $this->isSubset($product->auth_methods ?? [], $capabilities->authMethods);
    }

    public function isDisplayable(ProxyProduct $product): bool
    {
        if (! $this->supportsProduct($product)) {
            return false;
        }

        $restriction = $this->restrictions->resolve($product, sellabilityAlreadyConfirmed: true);

        if ($restriction === ProxyRestrictionType::Blocked
            || $this->restrictions->requiresManualReview($product)) {
            return false;
        }

        return true;
    }

    public function requiresKycApproval(User $buyer, ProxyProduct $product): bool
    {
        return $this->restrictions->resolve($product, sellabilityAlreadyConfirmed: true) === ProxyRestrictionType::KycRequired
            && ! $this->hasApprovedKyc($buyer);
    }

    public function purchase(
        User $buyer,
        int $productId,
        string $clientKey,
        string $quantity,
        string $seenAmount,
        ?string $ip,
    ): ProxyOrder {
        $this->assertOpen($buyer);

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $clientKey) !== 1) {
            throw ProxyPurchaseException::invalid();
        }

        $key = 'proxy:'.$buyer->getKey().':'.$clientKey;
        $existing = ProxyOrder::query()
            ->where('user_id', $buyer->getKey())
            ->where('idempotency_key', $key)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $this->throttle($buyer, $ip);

        $proxyOrder = DB::transaction(function () use ($buyer, $productId, $key, $quantity, $seenAmount, $ip): ProxyOrder {
            User::query()->lockForUpdate()->findOrFail($buyer->getKey());

            $existing = ProxyOrder::query()
                ->where('user_id', $buyer->getKey())
                ->where('idempotency_key', $key)
                ->first();

            if ($existing !== null) {
                if ((int) $existing->proxy_product_id !== $productId
                    || MoneyMath::decimal((string) $existing->quantity)->compareTo(MoneyMath::decimal($quantity)) !== 0) {
                    throw ProxyPurchaseException::invalid();
                }

                return $existing;
            }

            $product = ProxyProduct::query()
                ->sellable()
                ->with(['country', 'provider.accounts'])
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if ($product === null || ! $this->isDisplayable($product)) {
                throw ProxyPurchaseException::unavailable();
            }

            if ($this->requiresKycApproval($buyer, $product)) {
                throw ProxyPurchaseException::kycRequired();
            }

            if (! $this->pricing->isValidQuantity($product, $quantity)) {
                throw ProxyPurchaseException::invalid();
            }

            $normalizedQuantity = $this->pricing->normalizedQuantity($quantity);
            $charge = $this->pricing->quote($product, $quantity);
            $providerCost = $this->pricing->providerCost($product, $quantity);
            $trafficQuotaBytes = $this->pricing->trafficQuotaBytes($product, $quantity);

            if ($normalizedQuantity === null || $charge === null || $providerCost === null) {
                throw ProxyPurchaseException::unavailable();
            }

            if ($product->pricing_model === ProxyPricingModel::PerGb && $trafficQuotaBytes === null) {
                throw ProxyPurchaseException::unavailable();
            }

            $seen = MoneyMath::tryDecimal($seenAmount);

            if ($seen === null) {
                throw ProxyPurchaseException::invalid();
            }

            if ($seen->compareTo(MoneyMath::decimal($charge)) !== 0) {
                throw ProxyPurchaseException::priceChanged();
            }

            if (MoneyMath::decimal($charge)->compareTo(MoneyMath::decimal($providerCost)) < 0) {
                throw ProxyPurchaseException::unavailable();
            }

            $provider = $product->provider;
            $accountEnvironment = $product->apiSettings()->accountEnvironment;
            $providerAccount = $provider?->accounts
                ->first(fn (ProviderAccount $account): bool => $account->environment === $accountEnvironment && $account->status === 'valid');

            if (! $provider instanceof Provider || $providerAccount === null) {
                throw ProxyPurchaseException::unavailable();
            }

            try {
                $this->providers->for($product->provider_api);
            } catch (ProxyProviderNotConfiguredException) {
                throw ProxyPurchaseException::unavailable();
            }

            $order = $this->createOrder($buyer, $product, $charge, $key, $ip);
            $item = $this->createItem($order, $product, $charge, $providerCost);
            $this->payments->collect($order, $buyer);

            $attempt = ProviderOrderAttempt::query()->create([
                'order_item_id' => $item->getKey(),
                'provider_id' => $provider->getKey(),
                'attempt_no' => 1,
                'request_idempotency_key' => $key,
                'state' => 'queued',
            ]);

            if ($product->stock_count !== null) {
                $product->forceFill(['stock_count' => max(0, $product->stock_count - 1)])->save();
            }

            $proxyOrder = ProxyOrder::query()->create([
                'order_id' => $order->getKey(),
                'order_item_id' => $item->getKey(),
                'user_id' => $buyer->getKey(),
                'proxy_product_id' => $product->getKey(),
                'provider_id' => $provider->getKey(),
                'provider_account_id' => $providerAccount->getKey(),
                'provider_order_attempt_id' => $attempt->getKey(),
                'provider_api' => $product->provider_api,
                'provider_sku' => $product->provider_sku,
                'idempotency_key' => $key,
                'proxy_type' => $product->proxy_type,
                'pricing_model' => $product->pricing_model,
                'rotation_mode' => $product->rotation_mode,
                'country_id' => $product->country_id,
                'region' => $product->region,
                'city' => $product->city,
                'sticky_session_minutes' => $product->sticky_session_minutes,
                'quantity' => $normalizedQuantity,
                'traffic_quota_bytes' => $trafficQuotaBytes,
                'ip_count' => $product->pricing_model === ProxyPricingModel::PerIpTerm ? (int) $normalizedQuantity : null,
                'term_days' => $product->term_days,
                'quoted_price' => $charge,
                'quote_currency' => strtoupper((string) $product->sell_currency),
                'provider_cost' => $providerCost,
                'provider_cost_currency' => strtoupper((string) $product->provider_currency),
            ]);

            ProxyOrderEvent::record($proxyOrder, ProxyEventType::Created, [
                'source' => ProxyEventSource::User,
                'actor_type' => 'user',
                'actor_id' => $buyer->getKey(),
                'metadata' => ['order_number' => $order->order_number],
            ]);

            return $proxyOrder;
        }, attempts: 3);

        if ($proxyOrder->wasRecentlyCreated) {
            ProvisionProxyOrder::dispatch($proxyOrder->getKey())->afterCommit();
        }

        return $proxyOrder->refresh();
    }

    private function assertOpen(User $buyer): void
    {
        if (! $this->checkoutIsOpen()) {
            throw ProxyPurchaseException::closed();
        }

        if (setting_bool('auth.email_verification_required', true)
            && method_exists($buyer, 'hasVerifiedEmail')
            && ! $buyer->hasVerifiedEmail()) {
            throw ProxyPurchaseException::verifyEmail();
        }
    }

    private function hasApprovedKyc(User $buyer): bool
    {
        return $buyer->kycVerifications()
            ->where('subject_type', KycSubjectType::Individual->value)
            ->where('status', KycVerificationStatus::Approved)
            ->where(fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    /** @param list<string> $requested @param list<ProxyProtocol|ProxyAuthMethod> $supported */
    private function isSubset(array $requested, array $supported): bool
    {
        if ($requested === []) {
            return false;
        }

        $supportedValues = array_map(fn (ProxyProtocol|ProxyAuthMethod $value): string => $value->value, $supported);
        $requestedValues = array_map('strval', $requested);

        return array_diff($requestedValues, $supportedValues) === [];
    }

    private function createOrder(User $buyer, ProxyProduct $product, string $charge, string $key, ?string $ip): Order
    {
        $order = new Order;
        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $this->orderNumber(),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => null,
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => strtoupper((string) $product->sell_currency),
            'subtotal' => $charge,
            'discount_amount' => '0',
            'fee_total' => '0',
            'tax_total' => '0',
            'total' => $charge,
            'seller_gross' => $charge,
            'seller_fee' => '0',
            'seller_net' => $charge,
            'idempotency_key' => $key,
            'ip_address' => $ip,
        ]);

        $metadata = [
            'source' => 'proxy',
            'proxy_product_id' => $product->getKey(),
        ];

        if ($product->stock_count !== null) {
            $metadata['stock_reserved'] = [
                'table' => 'proxy_products',
                'id' => $product->getKey(),
                'quantity' => 1,
            ];
        }

        $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', $metadata)]);
        $order->save();

        return $order;
    }

    private function createItem(Order $order, ProxyProduct $product, string $charge, string $providerCost): OrderItem
    {
        $location = $product->country?->name ?? __('Worldwide');
        $item = new OrderItem;
        $item->forceFill([
            'order_id' => $order->getKey(),
            'title_snapshot' => $product->name.' ('.$location.')',
            'quantity' => 1,
            'unit_price' => $charge,
            'line_total' => $charge,
            'currency_code' => strtoupper((string) $product->sell_currency),
            'fulfillment_mode' => 'proxy',
            'status' => OrderStateMap::ITEM_PENDING,
            'supplier_cost' => $providerCost,
            'supplier_currency' => strtoupper((string) $product->provider_currency),
        ]);
        $item->forceFill(['options' => JsonColumn::encode($item, 'options', [
            'proxy_product_id' => $product->getKey(),
            'proxy_type' => $product->proxy_type->value,
            'pricing_model' => $product->pricing_model->value,
        ])]);
        $item->save();

        return $item;
    }

    private function throttle(User $buyer, ?string $ip): void
    {
        $max = max(1, (int) setting('orders.purchase_limit_per_minute', 6));

        foreach (['proxy-order:user:'.$buyer->getKey(), 'proxy-order:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ProxyPurchaseException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }

    private function orderNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';

        for ($i = 0; $i < 5; $i++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }
}
