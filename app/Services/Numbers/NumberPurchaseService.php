<?php

namespace App\Services\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Enums\NumberType;
use App\Exceptions\NumberProviderException;
use App\Exceptions\NumberPurchaseException;
use App\Jobs\Numbers\ProvisionNumberActivation;
use App\Models\Country;
use App\Models\NumberActivation;
use App\Models\NumberActivationEvent;
use App\Models\NumberOffer;
use App\Models\NumberProviderCountry;
use App\Models\NumberProviderService;
use App\Models\NumberService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Provider;
use App\Models\ProviderOrderAttempt;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Services\Providers\Numbers\NumberProviderManager;
use App\Support\Marketplace\JsonColumn;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Places a number order: validate, re-price on the server, take payment into the order hold,
 * create the order + activation, then queue provisioning. All DB work is one transaction, so a
 * failure before the provider is called leaves nothing charged.
 */
final class NumberPurchaseService
{
    public function __construct(
        private readonly OrderPaymentHandler $payments,
        private readonly NumberPricing $pricing,
        private readonly NumberRestrictionResolver $restrictions,
        private readonly NumberProviderManager $providers,
    ) {}

    public function purchase(
        User $buyer,
        int $offerId,
        string $clientKey,
        string $seenAmount,
        ?string $ip,
        string $expectedIso,
        string $expectedService,
    ): NumberActivation {
        $this->assertOpen($buyer);

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $clientKey) !== 1) {
            throw NumberPurchaseException::invalid();
        }

        $key = 'num:'.$buyer->getKey().':'.$clientKey;

        $existing = NumberActivation::query()->where('user_id', $buyer->getKey())->where('idempotency_key', $key)->first();

        if ($existing !== null) {
            return $existing; // a double click or a retry never creates a second order
        }

        $this->throttle($buyer, $ip);

        $activation = DB::transaction(function () use ($buyer, $offerId, $key, $seenAmount, $ip, $expectedIso, $expectedService): NumberActivation {
            // Serialise this user's purchases so the active-numbers cap cannot be raced.
            User::query()->lockForUpdate()->findOrFail($buyer->getKey());

            $existing = NumberActivation::query()->where('user_id', $buyer->getKey())->where('idempotency_key', $key)->first();

            if ($existing !== null) {
                return $existing;
            }

            $max = max(1, (int) setting('numbers.max_active_per_user', 5));

            if (NumberActivation::query()->where('user_id', $buyer->getKey())->whereIn('status', $this->nonTerminalValues())->count() >= $max) {
                throw NumberPurchaseException::tooManyActive($max);
            }

            [$offer, $service, $country, $provider, $charge] = $this->validatedOffer($offerId, $seenAmount, $expectedIso, $expectedService);

            $order = $this->createOrder($buyer, $offer, $charge, $key, $ip);
            $item = $this->createItem($order, $offer, $service, $country, $charge);

            $this->payments->collect($order, $buyer); // wallet debit into the order hold; throws if funds are short

            $attempt = ProviderOrderAttempt::query()->create([
                'order_item_id' => $item->getKey(),
                'provider_id' => $provider->getKey(),
                'attempt_no' => 1,
                'request_idempotency_key' => $key,
                'state' => 'queued',
            ]);

            $activation = new NumberActivation;
            $activation->fill([
                'order_id' => $order->getKey(),
                'order_item_id' => $item->getKey(),
                'user_id' => $buyer->getKey(),
                'number_offer_id' => $offer->getKey(),
                'provider_id' => $provider->getKey(),
                'provider_order_attempt_id' => $attempt->getKey(),
                'country_id' => $country->getKey(),
                'number_service_id' => $service->getKey(),
                'idempotency_key' => $key,
                'quoted_price' => $charge,
                'quote_currency' => strtoupper((string) $offer->sell_currency),
                'provider_cost' => (string) $offer->provider_cost,
                'provider_cost_currency' => strtoupper((string) $offer->provider_currency),
            ]);
            $activation->save();

            NumberActivationEvent::record($activation, NumberEventType::Created, [
                'source' => NumberEventSource::Customer,
                'actor_type' => 'user',
                'actor_id' => $buyer->getKey(),
                'metadata' => ['order_number' => $order->order_number],
            ]);

            return $activation;
        });

        ProvisionNumberActivation::dispatch($activation->getKey())->afterCommit();

        return $activation->refresh();
    }

    private function assertOpen(User $buyer): void
    {
        if (! setting_bool('services.temporary_numbers.enabled', false)
            || ! setting_bool('payments.checkout_enabled', false)
            || ! $this->payments->isAvailable()
            || setting_bool('tax.enabled', false)) { // tax is not supported for numbers yet
            throw NumberPurchaseException::closed();
        }

        if (setting_bool('auth.email_verification_required', true)
            && method_exists($buyer, 'hasVerifiedEmail') && ! $buyer->hasVerifiedEmail()) {
            throw NumberPurchaseException::verifyEmail();
        }
    }

    /** @return array{0: NumberOffer, 1: NumberService, 2: Country, 3: Provider, 4: string} */
    private function validatedOffer(int $offerId, string $seenAmount, string $expectedIso, string $expectedService): array
    {
        $offer = NumberOffer::query()->lockForUpdate()->find($offerId);

        if ($offer === null || $offer->number_type !== NumberType::Activation || ! $offer->isSellable()) {
            throw NumberPurchaseException::unavailable();
        }

        $service = NumberService::query()->where('is_active', true)->find($offer->number_service_id);
        $country = Country::query()->where('is_active', true)->find($offer->country_id);

        if ($service === null || $country === null
            || strtoupper($country->iso2) !== strtoupper($expectedIso)
            || $service->slug !== $expectedService) {
            throw NumberPurchaseException::unavailable();
        }

        $allowed = array_map(fn ($c) => strtoupper((string) $c), (array) setting('numbers.country_allowlist', []));
        $blocked = array_map('strval', (array) setting('numbers.prohibited_services', []));

        if (! in_array(strtoupper($country->iso2), $allowed, true) || in_array($service->slug, $blocked, true)) {
            throw NumberPurchaseException::unavailable();
        }

        if ($this->restrictions->resolve($service, $country) !== null) {
            throw NumberPurchaseException::restricted(); // fail closed: KYC/review flows are not built yet
        }

        $provider = Provider::query()->find($offer->provider_id);

        if ($provider === null || ! $provider->isUsable() || $provider->commercial_approved_at === null) {
            throw NumberPurchaseException::unavailable();
        }

        try {
            $this->providers->for($provider); // adapter allowlisted, account present
        } catch (NumberProviderException) {
            throw NumberPurchaseException::unavailable();
        }

        $providerService = NumberProviderService::query()->find($offer->number_provider_service_id);
        $providerCountry = NumberProviderCountry::query()->find($offer->number_provider_country_id);

        if (! $providerService?->is_active || ! $providerCountry?->is_active) {
            throw NumberPurchaseException::unavailable();
        }

        $currency = strtoupper((string) $offer->sell_currency);

        if ($currency !== strtoupper((string) $offer->provider_currency)) {
            throw NumberPurchaseException::unavailable(); // no FX policy yet
        }

        $charge = $this->pricing->charge((string) $offer->sell_price, $currency);
        $seen = MoneyMath::tryDecimal($seenAmount);

        if ($charge === null) {
            throw NumberPurchaseException::unavailable();
        }

        if ($seen === null) {
            throw NumberPurchaseException::invalid();
        }

        if ($seen->compareTo(MoneyMath::decimal($charge)) !== 0) {
            throw NumberPurchaseException::priceChanged();
        }

        if (MoneyMath::decimal($charge)->compareTo(MoneyMath::decimal((string) $offer->provider_cost)) < 0) {
            throw NumberPurchaseException::unavailable(); // never sell below cost
        }

        return [$offer, $service, $country, $provider, $charge];
    }

    private function createOrder(User $buyer, NumberOffer $offer, string $charge, string $key, ?string $ip): Order
    {
        $order = new Order;
        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $this->orderNumber(),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => null, // Greenland fulfils this service
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => strtoupper((string) $offer->sell_currency),
            'subtotal' => $charge,
            'discount_amount' => '0',
            'fee_total' => '0',
            'tax_total' => '0',
            'total' => $charge,
            'seller_gross' => $charge,
            'seller_fee' => '0',
            'seller_net' => $charge, // the whole amount is held until delivery, then released to platform revenue
            'idempotency_key' => $key,
            'ip_address' => $ip,
        ]);
        $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', [
            'source' => 'number_activation',
            'number_offer_id' => $offer->getKey(),
        ])]);
        $order->save();

        return $order;
    }

    private function createItem(Order $order, NumberOffer $offer, NumberService $service, Country $country, string $charge): OrderItem
    {
        $item = new OrderItem;
        $item->forceFill([
            'order_id' => $order->getKey(),
            'title_snapshot' => $service->name.' number ('.$country->name.')',
            'quantity' => 1,
            'unit_price' => $charge,
            'line_total' => $charge,
            'currency_code' => strtoupper((string) $offer->sell_currency),
            'fulfillment_mode' => 'number_activation',
            'status' => OrderStateMap::ITEM_PENDING,
            'supplier_cost' => (string) $offer->provider_cost,
            'supplier_currency' => strtoupper((string) $offer->provider_currency),
        ]);
        $item->forceFill(['options' => JsonColumn::encode($item, 'options', [
            'number_offer_id' => $offer->getKey(),
            'service' => $service->slug,
            'country' => $country->iso2,
        ])]);
        $item->save();

        return $item;
    }

    private function throttle(User $buyer, ?string $ip): void
    {
        $max = max(1, (int) setting('orders.purchase_limit_per_minute', 6));

        foreach (["number-order:user:{$buyer->getKey()}", 'number-order:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw NumberPurchaseException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }

    /** @return list<string> */
    private function nonTerminalValues(): array
    {
        return array_values(array_map(
            fn (NumberActivationStatus $s): string => $s->value,
            array_filter(NumberActivationStatus::cases(), fn (NumberActivationStatus $s): bool => ! $s->isTerminal()),
        ));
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