<?php

namespace App\Services\Boost;

use App\Models\Order;
use App\Services\Boost\Contracts\BoostFunds;
use App\Services\Boost\Data\ProviderOrderStatus;
use App\Services\Boost\Data\ProviderPhase;
use App\Support\Boost\BoostStates;
use App\Support\Marketplace\JsonColumn;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;

/** Finishes an order from delivery figures: settle funds, then update order, item and attempt in ONE transaction. */
final class BoostSettlement
{
    public function __construct(private readonly BoostFunds $funds) {}

    public function refundUnfulfilled(int $itemId, string $reason): void
    {
        $orderId = (int) DB::table('order_items')->where('id', $itemId)->value('order_id');

        if ($orderId > 0) {
            $this->finalise($orderId, 0, $reason);
        }
    }

    /** Idempotent: returns false and changes nothing if the order is already final or not paid. */
    public function finalise(int $orderId, int $delivered, string $reason, ?ProviderOrderStatus $status = null): bool
    {
        $result = DB::transaction(function () use ($orderId, $delivered, $reason, $status) {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();

            if (! $order || $order->payment_state !== BoostStates::PAYMENT_PAID || in_array($order->status, BoostStates::ORDER_FINAL, true)) {
                return null;
            }

            $item = DB::table('order_items')->where('order_id', $orderId)->where('fulfillment_mode', BoostStates::FULFILLMENT_MODE)->lockForUpdate()->first();

            if (! $item) {
                return null;
            }

            $quantity = (int) $item->quantity;
            $delivered = max(0, min($quantity, $delivered));
            $currency = strtoupper((string) $order->currency_code);
            $scale = MoneyFormatter::currency($currency)->decimals;
            ['charge' => $charge, 'refund' => $refund] = BoostPricing::split(MoneyMath::normalize($order->total), $delivered, $quantity, $scale);

            $this->funds->settle(Order::query()->whereKey($orderId)->firstOrFail(), $charge, $refund, $reason); // a failure rolls everything back

            [$orderStatus, $payment, $fulfilment, $itemStatus, $attemptState, $event] = match (true) {
                $delivered === $quantity => [BoostStates::ORDER_COMPLETED, BoostStates::PAYMENT_PAID, BoostStates::FULFILLMENT_COMPLETED, BoostStates::ITEM_DELIVERED, BoostStates::A_FULFILLED, 'completed'],
                $delivered === 0 => [BoostStates::ORDER_REFUNDED, BoostStates::PAYMENT_REFUNDED, BoostStates::FULFILLMENT_CANCELED, BoostStates::ITEM_CANCELED,
                    $status?->phase === ProviderPhase::Canceled ? BoostStates::A_CANCELED : BoostStates::A_FAILED, 'refunded'],
                default => [BoostStates::ORDER_PARTIALLY_REFUNDED, BoostStates::PAYMENT_PARTIALLY_REFUNDED, BoostStates::FULFILLMENT_PARTIAL, BoostStates::ITEM_PARTIAL, BoostStates::A_PARTIAL, 'partial'],
            };

            $meta = JsonColumn::decode($order->metadata);
            $meta['boost'] = ['delivered' => $delivered, 'charged' => $charge, 'refunded' => $refund, 'reason' => $reason, 'settled_at' => now()->toIso8601String()];

            DB::table('orders')->where('id', $orderId)->update([
                'status' => $orderStatus, 'payment_state' => $payment, 'fulfillment_state' => $fulfilment,
                'delivered_at' => $delivered > 0 ? now() : null, 'completed_at' => $delivered > 0 ? now() : null,
                'refunded_at' => MoneyMath::decimal($refund)->isGreaterThan('0') ? now() : null,
                'metadata' => json_encode($meta, JSON_THROW_ON_ERROR),
                'row_version' => DB::raw('row_version + 1'), 'updated_at' => now(),
            ]);

            $supplier = [];

            if ($status?->charge !== null && $item->provider_service_mapping_id !== null) {
                $mappingCurrency = DB::table('provider_service_mappings')->where('id', $item->provider_service_mapping_id)->value('currency_code');
                $supplier = $mappingCurrency ? ['supplier_cost' => $status->charge, 'supplier_currency' => $mappingCurrency] : [];
            }

            DB::table('order_items')->where('id', $item->id)->update(['status' => $itemStatus, 'updated_at' => now()] + $supplier);

            $attempt = DB::table('provider_order_attempts')->where('order_item_id', $item->id)->where('state', '!=', BoostStates::A_FAILED)->orderByDesc('attempt_no')->first();

            if ($attempt) {
                DB::table('provider_order_attempts')->where('id', $attempt->id)->update([
                    'state' => $attemptState, 'quantity_delivered' => $delivered, 'raw_status' => $status?->raw ?: $attempt->raw_status,
                    'completed_at' => now(), 'updated_at' => now(),
                ]);
            }

            return compact('order', 'orderStatus', 'event', 'delivered', 'quantity', 'charge', 'refund', 'currency');
        });

        if ($result === null) {
            return false;
        }

        ['order' => $order, 'orderStatus' => $orderStatus, 'event' => $event, 'delivered' => $delivered, 'quantity' => $quantity, 'charge' => $charge, 'refund' => $refund, 'currency' => $currency] = $result;

        OrderTransitions::record($orderId, (string) $order->status, $orderStatus, 'system', null, 'boost_'.$event, ['delivered' => $delivered, 'charged' => $charge, 'refunded' => $refund, 'reason' => $reason]);

        [$title, $body] = match ($event) {
            'completed' => [__('Order completed'), __('Your order was delivered in full.')],
            'partial' => [__('Order partly delivered'), __('We delivered :done of :total. The undelivered part (:refund) was returned to your wallet.', ['done' => number_format($delivered), 'total' => number_format($quantity), 'refund' => MoneyFormatter::format($refund, $currency)])],
            default => [__('Order refunded'), __('We could not deliver this order. :refund was returned to your wallet.', ['refund' => MoneyFormatter::format($refund, $currency)])],
        };

        BoostNotifier::send((int) $order->buyer_id, $event, (string) $order->order_number, $title, $body);

        return true;
    }
}