<?php

declare(strict_types=1);

namespace App\Services\Premium;

use App\Enums\OrderStatus;
use App\Enums\PremiumFieldType;
use App\Enums\PremiumOrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PremiumOrder;
use App\Models\PremiumOrderEvent;
use App\Models\PremiumPlan;
use App\Models\User;
use App\Notifications\PremiumOrderNotification;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\Marketplace\JsonColumn;
use App\Support\Premium\RecipientSchema;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class PremiumOrderService
{
    public function __construct(
        private readonly PremiumPricing $pricing,
        private readonly OrderPaymentHandler $payments,
        private readonly OrderFundsLifecycleService $funds,
    ) {}

    public function quote(int $planId, int $quantity): PremiumQuote
    {
        $plan = PremiumPlan::query()
            ->with(['service.category'])
            ->find($planId);

        if ($plan === null) {
            throw CheckoutException::unavailable();
        }

        return $this->pricing->quote($plan, $quantity);
    }

    /**
     * @param  array{recipient?: array<string, mixed>, region?: mixed}  $input
     *
     * @throws CheckoutException
     * @throws ValidationException
     */
    public function place(
        User $buyer,
        int $planId,
        int $quantity,
        array $input,
        bool $detailsConfirmed,
        string $idempotencyKey,
        ?string $note = null,
    ): PremiumOrder {
        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw CheckoutException::invalid();
        }

        if (! $detailsConfirmed) {
            throw ValidationException::withMessages([
                'confirmed' => __('Please confirm that you checked the recipient details.'),
            ]);
        }

        if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
            throw CheckoutException::verifyEmail();
        }

        if (! $this->payments->isAvailable() || ! setting_bool('payments.checkout_enabled', false)) {
            throw CheckoutException::closed();
        }

        if ($note !== null && mb_strlen($note) > 300) {
            throw ValidationException::withMessages([
                'note' => __('The note can be at most 300 characters.'),
            ]);
        }

        $plan = PremiumPlan::query()->with(['service.category'])->find($planId);

        if ($plan === null || ! $plan->isPurchasable()) {
            throw CheckoutException::unavailable();
        }

        $recipient = RecipientSchema::validate($plan, $input);
        $note = $note !== null ? mb_substr(trim($note), 0, 300) ?: null : null;
        $requestHash = $this->requestHash($planId, $quantity, $recipient, $note);

        if ($existing = $this->existingOrder($buyer, $idempotencyKey, $requestHash)) {
            return $existing;
        }

        $limiter = 'premium-place:'.$buyer->getKey();

        if (RateLimiter::tooManyAttempts($limiter, 6)) {
            throw CheckoutException::tooMany(RateLimiter::availableIn($limiter));
        }

        RateLimiter::hit($limiter, 60);

        try {
            return DB::transaction(function () use ($buyer, $planId, $quantity, $recipient, $idempotencyKey, $requestHash): PremiumOrder {
                if ($existing = $this->existingOrder($buyer, $idempotencyKey, $requestHash)) {
                    return $existing;
                }

                $plan = PremiumPlan::query()->with(['service.category'])->lockForUpdate()->find($planId);

                if ($plan === null || ! $plan->isPurchasable()) {
                    throw CheckoutException::unavailable();
                }

                $quote = $this->pricing->quote($plan, $quantity);
                $service = $plan->service;
                $serviceDisplay = $service->displayMedia();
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
                    'currency_code' => $quote->currency,
                    'subtotal' => $quote->subtotal,
                    'discount_amount' => '0',
                    'fee_total' => $quote->fee,
                    'tax_total' => '0',
                    'total' => $quote->total,
                    'seller_gross' => '0',
                    'seller_fee' => '0',
                    'seller_net' => '0',
                    'idempotency_key' => $idempotencyKey,
                    'ip_address' => request()->ip(),
                ]);
                $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', [
                    'source' => 'premium',
                    'request_hash' => $requestHash,
                ])]);
                $order->save();

                $item = new OrderItem;
                $item->forceFill([
                    'order_id' => $order->getKey(),
                    'title_snapshot' => $service->name.' · '.$plan->duration_label,
                    'image_snapshot' => $serviceDisplay['type'] === 'image' ? $service->image : null,
                    'icon_snapshot' => $service->icon,
                    'glyph_snapshot' => $service->glyph,
                    'quantity' => $quantity,
                    'unit_price' => $quote->unitPrice,
                    'line_total' => $quote->subtotal,
                    'currency_code' => $quote->currency,
                    'fulfillment_mode' => 'premium_subscription',
                    'status' => OrderStateMap::ITEM_PENDING,
                ]);
                $item->forceFill(['options' => JsonColumn::encode($item, 'options', [
                    'premium_service_id' => $service->getKey(),
                    'premium_plan_id' => $plan->getKey(),
                    'plan_name' => $plan->name,
                    'duration_label' => $plan->duration_label,
                ])]);
                $item->save();

                $fields = RecipientSchema::fields($plan);
                $primary = RecipientSchema::primaryField($fields);
                $premiumOrder = PremiumOrder::query()->forceCreate([
                    'order_item_id' => $item->getKey(),
                    'premium_plan_id' => $plan->getKey(),
                    'status' => PremiumOrderStatus::Queued,
                    'fulfillment_method' => $plan->effectiveMethod()->value,
                    'recipient_ciphertext' => ['values' => $recipient['values']],
                    'primary_identifier_type' => PremiumFieldType::from($primary['type'])->value,
                    'primary_identifier_masked' => RecipientSchema::mask($recipient['values'][$primary['key']] ?? ''),
                    'region_code' => $recipient['region'],
                    'activation_guide_snapshot' => $service->activation_guide ?? [],
                    'instructions_snapshot' => $plan->instructions,
                    'estimated_fulfillment_minutes' => $plan->estimated_fulfillment_minutes,
                ]);

                $this->payments->collect($order, $buyer);

                PremiumOrderEvent::query()->create([
                    'premium_order_id' => $premiumOrder->getKey(),
                    'event_type' => 'order_placed',
                    'new_status' => PremiumOrderStatus::Queued,
                    'actor_type' => 'customer',
                    'actor_id' => $buyer->getKey(),
                    'message' => __('Order placed and paid from your wallet.'),
                    'is_customer_visible' => true,
                ]);

                $buyer->notify(new PremiumOrderNotification(
                    orderNumber: $order->order_number,
                    serviceName: $service->name,
                ));

                return $premiumOrder->refresh();
            }, attempts: 3);
        } catch (QueryException $exception) {
            if ($existing = $this->existingOrder($buyer, $idempotencyKey, $requestHash)) {
                return $existing;
            }

            throw $exception;
        }
    }

    public function cancel(User $buyer, int $premiumOrderId): PremiumOrder
    {
        return DB::transaction(function () use ($buyer, $premiumOrderId): PremiumOrder {
            $premiumOrder = PremiumOrder::query()
                ->with(['orderItem.order'])
                ->whereKey($premiumOrderId)
                ->whereHas('orderItem.order', fn ($query) => $query->where('buyer_id', $buyer->getKey()))
                ->lockForUpdate()
                ->firstOrFail();

            if (! $premiumOrder->status->customerCanCancel()) {
                throw CheckoutException::notRefundable();
            }

            $order = $premiumOrder->orderItem?->order;

            if ($order === null || $order->status !== OrderStatus::Paid) {
                throw CheckoutException::notRefundable();
            }

            $this->funds->refundBeforeFulfillment($order, $buyer);
            $from = $premiumOrder->status;
            $premiumOrder->forceFill([
                'status' => PremiumOrderStatus::Canceled,
                'canceled_at' => now(),
            ])->save();
            $premiumOrder->orderItem->forceFill(['status' => OrderStateMap::ITEM_CANCELED])->save();

            PremiumOrderEvent::query()->create([
                'premium_order_id' => $premiumOrder->getKey(),
                'event_type' => 'status_changed',
                'old_status' => $from,
                'new_status' => PremiumOrderStatus::Canceled,
                'actor_type' => 'customer',
                'actor_id' => $buyer->getKey(),
                'message' => __('Order canceled and refunded to your wallet.'),
                'is_customer_visible' => true,
            ]);

            return $premiumOrder->refresh();
        }, attempts: 3);
    }

    private function existingOrder(User $buyer, string $key, string $requestHash): ?PremiumOrder
    {
        $order = Order::query()
            ->with('items.premiumOrder')
            ->where('idempotency_key', $key)
            ->first();

        if ($order === null) {
            return null;
        }

        if ((int) $order->buyer_id !== (int) $buyer->getKey()
            || ($order->metadata['source'] ?? null) !== 'premium'
            || ($order->metadata['request_hash'] ?? null) !== $requestHash) {
            throw CheckoutException::invalid();
        }

        $premiumOrder = $order->items->first()?->premiumOrder;

        if ($premiumOrder === null) {
            throw new RuntimeException('A premium order is missing its subscription record.');
        }

        return $premiumOrder;
    }

    /**
     * @param  array{values: array<string, string>, region: ?string, primary_type: string, primary: string}  $recipient
     */
    private function requestHash(int $planId, int $quantity, array $recipient, ?string $note): string
    {
        return hash('sha256', json_encode([
            'plan_id' => $planId,
            'quantity' => $quantity,
            'recipient' => $recipient['values'],
            'region' => $recipient['region'],
            'note' => $note,
        ], JSON_THROW_ON_ERROR));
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
