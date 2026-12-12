<?php

namespace App\Services\Boost;

use App\Jobs\Boost\SubmitBoostOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Boost\Contracts\BoostFunds;
use App\Support\Boost\BoostStates;
use App\Support\Boost\TargetValidator;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/** Everything a buyer can do: place, cancel, refill. Ownership is checked in the query, never trusted from the browser. */
final class BoostOrderService
{
    public function __construct(
        private readonly BoostGate $gate,
        private readonly BoostQuoter $quoter,
        private readonly BoostFunds $funds,
        private readonly TargetValidator $targets,
        private readonly BoostProviderManager $providers,
    ) {}

    /** @throws BoostOrderException */
    public function quote(int $serviceId, int $quantity, bool $lock = false): BoostQuote
    {
        if (setting_bool('tax.enabled', false)) {
            throw BoostOrderException::message(__('Tax calculation is not available for boosting yet.'));
        }

        return $this->quoter->quote($serviceId, $quantity, $lock);
    }

    /** @throws BoostOrderException */
    public function place(User $buyer, int $serviceId, int $quantity, string $link, string $key, string $seenTotal, ?string $ip): Order
    {
        if ($reason = $this->gate->reason()) {
            throw BoostOrderException::message($reason);
        }

        if (setting_bool('auth.email_verification_required', true) && method_exists($buyer, 'hasVerifiedEmail') && ! $buyer->hasVerifiedEmail()) {
            throw BoostOrderException::verifyEmail();
        }

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $key) !== 1) {
            throw BoostOrderException::invalid();
        }

        $existing = Order::query()->where('buyer_id', $buyer->getKey())->where('idempotency_key', $key)->first();

        if ($existing !== null) {
            return $existing; // a double click or a retry never creates a second order
        }

        $this->throttle($buyer, $ip);
        $this->assertCapacity($buyer);

        $preview = $this->quote($serviceId, $quantity);

        try {
            $target = $this->targets->link($link, $preview->platformCode);
        } catch (InvalidArgumentException $e) {
            throw BoostOrderException::message($e->getMessage());
        }

        if (mb_strlen($target) > 255) {
            throw BoostOrderException::message(__('That link is too long. Use the shortest link to your profile or post.'));
        }

        $order = DB::transaction(function () use ($buyer, $serviceId, $quantity, $target, $key, $seenTotal, $ip): Order {
            $quote = $this->quote($serviceId, $quantity, lock: true);

            if (! hash_equals($quote->total, $seenTotal)) {
                throw BoostOrderException::priceChanged();
            }

            $order = $this->createOrder($buyer, $quote, $key, $ip);
            $this->createItem($order, $quote, $target);

            return $order;
        });

        try {
            $this->funds->hold($order, $buyer);
        } catch (BoostFundsException $e) {
            $this->cancelUnpaid((int) $order->getKey());

            throw BoostOrderException::message($e->getMessage());
        } catch (Throwable $e) {
            report($e);

            if (! $this->isPaid((int) $order->getKey())) {
                $this->cancelUnpaid((int) $order->getKey());

                throw BoostOrderException::failed();
            }
        }

        $itemId = (int) DB::table('order_items')->where('order_id', $order->getKey())->value('id');
        OrderTransitions::record((int) $order->getKey(), BoostStates::ORDER_PENDING_PAYMENT, BoostStates::ORDER_PAID, 'user', (int) $buyer->getKey(), 'boost_placed', ['quantity' => $quantity, 'service' => $preview->title]);
        BoostNotifier::send((int) $buyer->getKey(), 'placed', (string) $order->order_number, __('Order placed'), __('We received your order and are sending it for delivery.'));
        SubmitBoostOrder::dispatch($itemId);

        return $order->refresh();
    }

    /** @return string a message safe to show @throws BoostOrderException */
    public function cancel(User $buyer, string $number): string
    {
        $ctx = $this->context($buyer, $number);

        if ($ctx->order_status !== BoostStates::ORDER_IN_PROGRESS || ! in_array($ctx->attempt_state, BoostStates::POLLED, true) || $ctx->ref === null || ! $ctx->cancel_supported) {
            throw BoostOrderException::message(__('This order cannot be canceled.'));
        }

        $options = JsonColumn::decode($ctx->options);

        if (isset($options['cancel_requested_at'])) {
            throw BoostOrderException::message(__('A cancellation has already been requested for this order.'));
        }

        return $this->locked($ctx->item_id, function () use ($ctx, $options): string {
            try {
                $accepted = $this->providers->provider($ctx->provider_slug)->cancel([(string) $ctx->ref])[(string) $ctx->ref] ?? false;
            } catch (BoostProviderException) {
                throw BoostOrderException::message(__('We could not reach the provider. Please try again shortly.'));
            }

            if (! $accepted) {
                throw BoostOrderException::message(__('The provider could not cancel this order. It may already be in progress.'));
            }

            $options['cancel_requested_at'] = now()->toIso8601String();
            $this->saveOptions($ctx->item_id, $options);
            OrderTransitions::record($ctx->order_id, $ctx->order_status, $ctx->order_status, 'user', (int) $ctx->buyer_id, 'boost_cancel_requested');

            return __('Cancellation requested. Anything not delivered will be returned to your wallet.');
        });
    }

    /** @return string a message safe to show @throws BoostOrderException */
    public function refill(User $buyer, string $number): string
    {
        $ctx = $this->context($buyer, $number);
        $options = JsonColumn::decode($ctx->options);
        $refills = array_values((array) ($options['refills'] ?? []));
        $limits = (array) config('boost.limits');

        if ($ctx->order_status !== BoostStates::ORDER_COMPLETED || ! $ctx->refill_supported || $ctx->ref === null) {
            throw BoostOrderException::message(__('A refill is not available for this order.'));
        }

        $completed = $ctx->completed_at ? Carbon::parse($ctx->completed_at) : null;

        if ($completed === null || $completed->lt(now()->subDays((int) ($ctx->guarantee_days ?: 30)))) {
            throw BoostOrderException::message(__('The refill period for this order has ended.'));
        }

        if (count($refills) >= (int) ($limits['max_refills'] ?? 3)) {
            throw BoostOrderException::message(__('You have used all the refills for this order.'));
        }

        foreach ($refills as $r) {
            if (($r['status'] ?? '') === 'pending') {
                throw BoostOrderException::message(__('A refill is already in progress for this order.'));
            }
        }

        $last = $refills === [] ? null : Carbon::parse((string) end($refills)['requested_at']);

        if ($last !== null && $last->gt(now()->subHours((int) ($limits['refill_cooldown_hours'] ?? 24)))) {
            throw BoostOrderException::message(__('Please wait before requesting another refill.'));
        }

        return $this->locked($ctx->item_id, function () use ($ctx, $options, $refills): string {
            try {
                $refillId = $this->providers->provider($ctx->provider_slug)->refill((string) $ctx->ref);
            } catch (BoostProviderException) {
                throw BoostOrderException::message(__('We could not reach the provider. Please try again shortly.'));
            }

            if ($refillId === null) {
                throw BoostOrderException::message(__('The provider did not accept the refill request.'));
            }

            $refills[] = ['id' => $refillId, 'status' => 'pending', 'requested_at' => now()->toIso8601String()];
            $options['refills'] = $refills;
            $this->saveOptions($ctx->item_id, $options);

            return __('Refill requested. We will notify you when it is done.');
        });
    }

    private function locked(int $itemId, callable $work): string
    {
        $lock = Cache::lock("boost:action:{$itemId}", 40);

        if (! $lock->get()) {
            throw BoostOrderException::message(__('Another action is in progress for this order. Please wait a moment.'));
        }

        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    private function context(User $buyer, string $number): object
    {
        $row = DB::table('orders as o')
            ->join('order_items as i', 'i.order_id', '=', 'o.id')
            ->leftJoin('provider_order_attempts as a', fn ($j) => $j->on('a.order_item_id', '=', 'i.id')->where('a.state', '!=', BoostStates::A_FAILED))
            ->leftJoin('provider_service_mappings as m', 'm.id', '=', 'a.provider_service_mapping_id')
            ->leftJoin('providers as p', 'p.id', '=', 'a.provider_id')
            ->leftJoin('boost_services as s', 's.id', '=', 'i.boost_service_id')
            ->where('o.order_number', $number)->where('o.buyer_id', $buyer->getKey())->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)
            ->first([
                'o.id as order_id', 'o.status as order_status', 'o.buyer_id', 'o.completed_at', 'i.id as item_id', 'i.options',
                'a.state as attempt_state', 'a.provider_order_reference as ref', 'p.slug as provider_slug',
                'm.cancel_supported', 'm.refill_supported', 's.guarantee_days',
            ]);

        return $row ?? throw BoostOrderException::message(__('Order not found.'));
    }

    /** @param array<string, mixed> $options */
    private function saveOptions(int $itemId, array $options): void
    {
        DB::table('order_items')->where('id', $itemId)->update(['options' => json_encode($options, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
    }

    private function throttle(User $buyer, ?string $ip): void
    {
        $max = max(1, (int) config('boost.limits.orders_per_minute', 5));

        foreach (["boost-order:user:{$buyer->getKey()}", 'boost-order:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw BoostOrderException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }

    private function assertCapacity(User $buyer): void
    {
        $open = DB::table('orders as o')->join('order_items as i', 'i.order_id', '=', 'o.id')
            ->where('o.buyer_id', $buyer->getKey())->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)
            ->whereIn('o.status', BoostStates::ORDER_OPEN)->count();

        if ($open >= max(1, (int) config('boost.limits.max_open_orders', 10))) {
            throw BoostOrderException::busy();
        }
    }

    private function createOrder(User $buyer, BoostQuote $quote, string $key, ?string $ip): Order
    {
        $order = new Order;

        $order->forceFill([
            'uuid' => (string) Str::uuid(), 'order_number' => $this->orderNumber(), 'buyer_id' => $buyer->getKey(), 'seller_id' => null,
            'status' => BoostStates::ORDER_PENDING_PAYMENT, 'payment_state' => BoostStates::PAYMENT_UNPAID, 'fulfillment_state' => BoostStates::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'none', 'currency_code' => $quote->currency,
            'subtotal' => $quote->total, 'discount_amount' => '0', 'fee_total' => '0', 'tax_total' => '0', 'total' => $quote->total,
            'seller_gross' => '0', 'seller_fee' => '0', 'seller_net' => '0',
            'idempotency_key' => $key, 'ip_address' => $ip,
        ]);

        $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', ['source' => 'boost', 'platform' => $quote->platformCode, 'service_type' => $quote->serviceType])]);
        $order->save();

        return $order;
    }

    private function createItem(Order $order, BoostQuote $quote, string $target): void
    {
        $item = new OrderItem;

        $item->forceFill([
            'order_id' => $order->getKey(), 'product_id' => null, 'boost_service_id' => $quote->serviceId, 'title_snapshot' => $quote->title, 'image_snapshot' => $quote->imagePath,
            'icon_snapshot' => null, 'glyph_snapshot' => null, 'quantity' => $quote->quantity, 'unit_price' => $quote->unitPrice,
            'line_total' => $quote->total, 'currency_code' => $quote->currency, 'fulfillment_mode' => BoostStates::FULFILLMENT_MODE,
            'target' => $target, 'status' => BoostStates::ITEM_PENDING,
        ]);

        $item->forceFill(['options' => JsonColumn::encode($item, 'options', ['platform' => $quote->platformCode, 'service_type' => $quote->serviceType, 'refills' => []])]);
        $item->save();
    }

    private function orderNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';

        for ($i = 0; $i < 5; $i++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! DB::table('orders')->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }

    private function isPaid(int $orderId): bool
    {
        return DB::table('orders')->where('id', $orderId)->value('payment_state') === BoostStates::PAYMENT_PAID;
    }

    private function cancelUnpaid(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();

            if (! $order || $order->payment_state !== BoostStates::PAYMENT_UNPAID) {
                return;
            }

            DB::table('orders')->where('id', $orderId)->update([
                'status' => BoostStates::ORDER_CANCELED, 'fulfillment_state' => BoostStates::FULFILLMENT_CANCELED, 'canceled_at' => now(),
                'cancel_reason' => 'payment_failed', 'row_version' => DB::raw('row_version + 1'), 'updated_at' => now(),
            ]);
            DB::table('order_items')->where('order_id', $orderId)->update(['status' => BoostStates::ITEM_CANCELED, 'updated_at' => now()]);
        });

        OrderTransitions::record($orderId, BoostStates::ORDER_PENDING_PAYMENT, BoostStates::ORDER_CANCELED, 'system', null, 'boost_payment_failed');
    }
}
