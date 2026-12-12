<?php

namespace App\Services\Bills;

use App\Enums\BillOrderStatus;
use App\Exceptions\BillPaymentCheckoutException;
use App\Jobs\Bills\ProcessBillOrder;
use App\Models\BillOrder;
use App\Models\BillProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProviderOrderAttempt;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Services\Providers\Bills\BillPaymentManager;
use App\Services\Providers\Bills\BillPaymentProviderException;
use App\Services\Providers\Bills\BillPaymentUnavailableException;
use App\Services\Providers\Bills\Data\BillPriceQuote;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class BillPurchaseService
{
    public function __construct(
        private readonly OrderPaymentHandler $payments,
        private readonly BillPricing $pricing,
        private readonly BillPaymentManager $providers,
    ) {}

    public function checkoutIsOpen(): bool
    {
        return (bool) config('bill-payments.checkout_enabled')
            && setting_bool('payments.checkout_enabled', false)
            && $this->payments->isAvailable()
            && ! setting_bool('tax.enabled', false);
    }

    /**
     * @param  array<array-key, mixed>  $customerData
     */
    public function purchase(
        User $buyer,
        int $productId,
        string $clientKey,
        ?string $amount,
        string $seenTotal,
        array $customerData,
        ?string $ip,
    ): BillOrder {
        $this->assertOpen($buyer);

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $clientKey) !== 1) {
            throw BillPaymentCheckoutException::invalid();
        }

        $idempotencyKey = 'bill:'.$buyer->getKey().':'.$clientKey;
        $customerData = $this->normalizeCustomerInput($customerData);
        $customerHash = $this->customerHash($customerData);
        $existing = BillOrder::query()
            ->where('user_id', $buyer->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            $this->assertSameRequest($existing, $productId, $customerHash);

            return $existing;
        }

        $customerData = $this->validatedCustomerData($productId, $customerData);
        $customerHash = $this->customerHash($customerData);
        $this->throttle($buyer, $ip);

        $productForValidation = BillProduct::query()
            ->sellable()
            ->with(['provider', 'providerAccount', 'country'])
            ->find($productId);

        if (! $productForValidation instanceof BillProduct) {
            throw BillPaymentCheckoutException::unavailable();
        }

        if ($productForValidation->provider_data_hash === null || $productForValidation->provider_data_hash === '') {
            throw BillPaymentCheckoutException::unavailable();
        }

        $productHash = $productForValidation->provider_data_hash;
        $productUpdatedAt = $productForValidation->updated_at?->toIso8601String();
        $providerRequestId = now('Africa/Lagos')->format('YmdHi').Str::lower(Str::random(20));

        if ($productForValidation->requires_validation) {
            $this->validateWithProvider($productForValidation, $customerData);
        }

        $billOrder = DB::transaction(function () use (
            $buyer,
            $productId,
            $productHash,
            $productUpdatedAt,
            $idempotencyKey,
            $providerRequestId,
            $amount,
            $seenTotal,
            $customerData,
            $customerHash,
            $ip,
        ): BillOrder {
            User::query()->lockForUpdate()->findOrFail($buyer->getKey());

            $existing = BillOrder::query()
                ->where('user_id', $buyer->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                $this->assertSameRequest($existing, $productId, $customerHash);

                return $existing;
            }

            $product = BillProduct::query()
                ->sellable()
                ->with(['provider', 'providerAccount', 'providerCapability', 'country'])
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product instanceof BillProduct
                || ! hash_equals($productHash, (string) $product->provider_data_hash)
                || $product->updated_at?->toIso8601String() !== $productUpdatedAt
                || ! $product->country?->allows('checkout')) {
                throw BillPaymentCheckoutException::unavailable();
            }

            $quote = $this->pricing->quote($product, $amount);
            $seen = MoneyMath::tryDecimal($seenTotal);

            if ($quote === null || $seen === null) {
                throw BillPaymentCheckoutException::invalid();
            }

            if ($seen->compareTo(MoneyMath::decimal($quote->total)) !== 0) {
                throw BillPaymentCheckoutException::priceChanged();
            }

            $provider = $product->provider;
            $account = $product->providerAccount;
            $capability = $product->providerCapability;

            if ($provider === null || $account === null || $capability === null
                || (int) $capability->provider_id !== (int) $provider->getKey()
                || ! $provider->isUsable()
                || $provider->commercial_approved_at === null) {
                throw BillPaymentCheckoutException::unavailable();
            }

            try {
                $this->providers->adapterFor($provider, $account, $product->service);
            } catch (BillPaymentProviderException $exception) {
                Log::warning('Bill payment provider account is not ready.', [
                    'provider_id' => $provider->getKey(),
                    'safe_error_code' => $exception->safeErrorCode,
                ]);

                throw BillPaymentCheckoutException::unavailable();
            } catch (BillPaymentUnavailableException) {
                throw BillPaymentCheckoutException::unavailable();
            }

            $order = $this->createOrder($buyer, $product, $quote, $idempotencyKey, $ip);
            $item = $this->createOrderItem($order, $product, $quote->total, $quote->providerCost);
            $this->payments->collect($order, $buyer);

            $attempt = ProviderOrderAttempt::query()->create([
                'order_item_id' => $item->getKey(),
                'provider_id' => $provider->getKey(),
                'attempt_no' => 1,
                'request_idempotency_key' => $providerRequestId,
                'state' => 'queued',
            ]);

            $billOrder = new BillOrder;
            $billOrder->forceFill([
                'order_id' => $order->getKey(),
                'order_item_id' => $item->getKey(),
                'user_id' => $buyer->getKey(),
                'bill_product_id' => $product->getKey(),
                'provider_id' => $provider->getKey(),
                'provider_account_id' => $account->getKey(),
                'provider_order_attempt_id' => $attempt->getKey(),
                'country_id' => $product->country_id,
                'idempotency_key' => $idempotencyKey,
                'customer_data' => $customerData,
                'customer_data_masked' => $this->maskCustomerData($customerData),
                'customer_hash' => $customerHash,
                'service' => $product->service,
                'biller_name_snapshot' => $product->biller_name,
                'product_name_snapshot' => $product->name,
                'amount' => $quote->amount,
                'fee_amount' => $quote->feeAmount,
                'quoted_price' => $quote->total,
                'quote_currency' => $quote->currencyCode,
                'provider_cost' => $quote->providerCost,
                'provider_cost_currency' => $quote->providerCostCurrencyCode,
                'markup_percent' => $quote->markupPercent,
                'status' => BillOrderStatus::Pending,
                'ip_address' => $ip,
                'meta' => [
                    'provider_product_code' => $product->provider_product_code,
                    'provider_data_hash' => $product->provider_data_hash,
                    'provider_service_id' => $product->meta['service_id'] ?? null,
                    'provider_variation_code' => $product->meta['variation_code'] ?? null,
                    'provider_request_id' => $providerRequestId,
                    'customer_validation_required' => $product->requires_validation,
                ],
            ]);
            $billOrder->save();

            return $billOrder;
        }, attempts: 3);

        if ($billOrder->wasRecentlyCreated) {
            ProcessBillOrder::dispatch($billOrder->getKey())->afterCommit();
        }

        return $billOrder->refresh();
    }

    private function assertOpen(User $buyer): void
    {
        if (! $this->checkoutIsOpen()) {
            throw BillPaymentCheckoutException::closed();
        }

        if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
            throw BillPaymentCheckoutException::verifyEmail();
        }
    }

    /** @param array<array-key, mixed> $customerData
     * @return array<string, string>
     */
    private function normalizeCustomerInput(array $customerData): array
    {
        foreach ($customerData as $key => $value) {
            if (! is_string($key) || ! is_string($value)) {
                throw BillPaymentCheckoutException::invalid();
            }

            $customerData[$key] = trim($value);
        }

        return $customerData;
    }

    /**
     * @param  array<string, string>  $customerData
     * @return array<string, string>
     */
    private function validatedCustomerData(int $productId, array $customerData): array
    {
        $product = BillProduct::query()->sellable()->find($productId);

        if (! $product instanceof BillProduct) {
            throw BillPaymentCheckoutException::unavailable();
        }

        $rules = [];

        foreach ($product->customer_fields ?? [] as $field) {
            if (! is_array($field)
                || ! is_string($field['name'] ?? null)
                || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/', $field['name']) !== 1) {
                throw BillPaymentCheckoutException::unavailable();
            }

            if (isset($rules[$field['name']])) {
                throw BillPaymentCheckoutException::unavailable();
            }

            $rules[$field['name']] = [
                ($field['required'] ?? false) === true ? 'required' : 'nullable',
                'string',
                'max:255',
            ];
        }

        if (array_diff(array_keys($customerData), array_keys($rules)) !== []) {
            throw BillPaymentCheckoutException::invalid();
        }

        $validated = Validator::make($customerData, $rules)->validate();

        return $validated;
    }

    /** @param array<string, string> $customerData */
    private function validateWithProvider(BillProduct $product, array $customerData): void
    {
        $provider = $product->provider;
        $account = $product->providerAccount;

        if ($provider === null || $account === null) {
            throw BillPaymentCheckoutException::unavailable();
        }

        try {
            $result = $this->providers
                ->adapterFor($provider, $account, $product->service)
                ->validateCustomer($account, $product, $customerData);
        } catch (BillPaymentProviderException|BillPaymentUnavailableException $exception) {
            Log::warning('Bill customer validation could not be completed.', [
                'provider_id' => $provider->getKey(),
                'safe_error_code' => $exception instanceof BillPaymentProviderException
                    ? $exception->safeErrorCode
                    : 'provider_not_ready',
            ]);

            throw BillPaymentCheckoutException::unavailable();
        }

        if (! $result->valid) {
            throw BillPaymentCheckoutException::invalid();
        }
    }

    private function throttle(User $buyer, ?string $ip): void
    {
        $maxAttempts = max(1, (int) config('bill-payments.purchase_limit_per_minute', 5));

        foreach (['bill-order:user:'.$buyer->getKey(), 'bill-order:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw BillPaymentCheckoutException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }

    private function assertSameRequest(BillOrder $existing, int $productId, string $customerHash): void
    {
        if ((int) $existing->bill_product_id !== $productId
            || ! hash_equals((string) $existing->customer_hash, $customerHash)) {
            throw BillPaymentCheckoutException::invalid();
        }
    }

    /** @param array<string, string> $customerData */
    private function customerHash(array $customerData): string
    {
        ksort($customerData);

        return hash('sha256', json_encode($customerData, JSON_THROW_ON_ERROR));
    }

    /** @param array<string, string> $customerData
     * @return array<string, string>
     */
    private function maskCustomerData(array $customerData): array
    {
        $masked = [];

        foreach ($customerData as $key => $value) {
            $length = mb_strlen($value);
            $masked[$key] = str_repeat('*', min(12, max(4, $length - 4))).mb_substr($value, max(0, $length - 4));
        }

        return $masked;
    }

    private function createOrder(
        User $buyer,
        BillProduct $product,
        BillPriceQuote $quote,
        string $key,
        ?string $ip,
    ): Order {
        $currency = strtoupper((string) $product->currency_code);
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
            'currency_code' => $currency,
            'subtotal' => $quote->amount,
            'discount_amount' => '0',
            'fee_total' => $quote->feeAmount,
            'tax_total' => '0',
            'total' => $quote->total,
            'seller_gross' => $quote->total,
            'seller_fee' => '0',
            'seller_net' => $quote->total,
            'idempotency_key' => $key,
            'ip_address' => $ip,
            'metadata' => [
                'source' => 'bill_payment',
                'bill_product_id' => $product->getKey(),
            ],
        ]);
        $order->save();

        return $order;
    }

    private function createOrderItem(Order $order, BillProduct $product, string $total, string $providerCost): OrderItem
    {
        $item = new OrderItem;
        $item->forceFill([
            'order_id' => $order->getKey(),
            'title_snapshot' => $product->biller_name.' - '.$product->name,
            'quantity' => 1,
            'unit_price' => $total,
            'line_total' => $total,
            'currency_code' => strtoupper((string) $product->currency_code),
            'fulfillment_mode' => 'bill_payment',
            'status' => OrderStateMap::ITEM_PENDING,
            'supplier_cost' => $providerCost,
            'supplier_currency' => strtoupper((string) $product->provider_cost_currency),
            'options' => [
                'bill_product_id' => $product->getKey(),
                'service' => $product->service->value,
                'country_id' => $product->country_id,
            ],
        ]);
        $item->save();

        return $item;
    }

    private function orderNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }
}
