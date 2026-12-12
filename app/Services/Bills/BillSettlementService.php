<?php

namespace App\Services\Bills;

use App\Enums\BillOrderStatus;
use App\Enums\BillRefundStatus;
use App\Enums\OrderStatus;
use App\Models\BillOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\Refund;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

final class BillSettlementService
{
    public function __construct(private readonly OrderFundsLifecycleService $funds) {}

    public function complete(BillOrder $billOrder): void
    {
        DB::transaction(function () use ($billOrder): void {
            $order = Order::query()->lockForUpdate()->findOrFail($billOrder->order_id);
            $lockedBillOrder = BillOrder::query()->whereKey($billOrder->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($lockedBillOrder->status, [BillOrderStatus::Failed, BillOrderStatus::Reversed], true)) {
                throw new LogicException('A failed or reversed bill order cannot be completed.');
            }

            if ($lockedBillOrder->status !== BillOrderStatus::Completed) {
                $lockedBillOrder->transitionTo(BillOrderStatus::Completed, 'provider_confirmed');
            }

            $orderStatus = $this->orderStatus($order);

            if ($orderStatus === OrderStatus::Paid) {
                $order->forceFill([
                    'status' => OrderStatus::Delivered,
                    'fulfillment_state' => OrderStateMap::FULFILLMENT_COMPLETED,
                    'delivered_at' => now(),
                    'row_version' => $order->row_version + 1,
                ])->save();
                $orderStatus = OrderStatus::Delivered;

                OrderStateTransition::query()->create([
                    'order_id' => $order->getKey(),
                    'from_state' => OrderStatus::Paid->value,
                    'to_state' => OrderStatus::Delivered->value,
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'reason_code' => 'bill_payment_completed',
                    'metadata' => ['bill_order_id' => $lockedBillOrder->getKey()],
                ]);

                OrderItem::query()->whereKey($lockedBillOrder->order_item_id)
                    ->update(['status' => OrderStateMap::ITEM_DELIVERED]);
            } elseif (! in_array($orderStatus, [OrderStatus::Delivered, OrderStatus::Completed], true)) {
                throw new LogicException('A bill order cannot settle before its wallet order is delivered.');
            }

            if ($orderStatus !== OrderStatus::Completed) {
                $this->funds->completeAutomatically($order, 'bill_payment_completed');
            }
        }, attempts: 3);
    }

    public function refundFailed(BillOrder $billOrder, string $reason = 'bill_payment_failed'): bool
    {
        $billOrder = BillOrder::query()->whereKey($billOrder->getKey())->firstOrFail();
        $order = Order::query()->findOrFail($billOrder->order_id);

        if ($billOrder->refund_status === BillRefundStatus::Completed) {
            return true;
        }

        $this->prepareRefund($billOrder);

        if ($this->orderStatus($order) === OrderStatus::Refunded) {
            $this->setRefundStatus($billOrder, BillRefundStatus::Completed, $this->refundId($order));

            return true;
        }

        try {
            $this->funds->refundBeforeFulfillmentBySystem($order, $reason);
        } catch (Throwable $exception) {
            report($exception);
            $this->setRefundStatus($billOrder, BillRefundStatus::Failed);

            return false;
        }

        DB::transaction(function () use ($billOrder, $order): void {
            OrderItem::query()
                ->whereKey($billOrder->order_item_id)
                ->update(['status' => OrderStateMap::ITEM_CANCELED]);
            $this->setRefundStatus($billOrder, BillRefundStatus::Completed, $this->refundId($order));
        }, attempts: 3);

        return true;
    }

    private function prepareRefund(BillOrder $billOrder): void
    {
        $status = BillOrder::query()->whereKey($billOrder->getKey())->firstOrFail()->refund_status;

        if ($status === BillRefundStatus::NotApplicable) {
            $this->setRefundStatus($billOrder, BillRefundStatus::Pending);
            $status = BillRefundStatus::Pending;
        }

        if (in_array($status, [BillRefundStatus::Pending, BillRefundStatus::Failed], true)) {
            $this->setRefundStatus($billOrder, BillRefundStatus::Initiated);
        } elseif ($status === BillRefundStatus::Completed) {
            return;
        }
    }

    private function setRefundStatus(BillOrder $billOrder, BillRefundStatus $to, ?int $refundId = null): void
    {
        DB::transaction(function () use ($billOrder, $to, $refundId): void {
            $locked = BillOrder::query()->whereKey($billOrder->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->refund_status;

            if ($from === $to) {
                return;
            }

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Bill refund status cannot move from {$from->value} to {$to->value}.");
            }

            $attributes = ['refund_status' => $to];

            if ($refundId !== null) {
                $attributes['refund_id'] = $refundId;
            }

            if ($to === BillRefundStatus::Failed) {
                $meta = $locked->meta ?? [];
                $meta['refund_attempts'] = (int) ($meta['refund_attempts'] ?? 0) + 1;
                $attributes['meta'] = $meta;
            }

            $locked->forceFill($attributes)->save();
        }, attempts: 3);
    }

    private function refundId(Order $order): ?int
    {
        $id = Refund::query()->where('order_id', $order->getKey())->latest('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function orderStatus(Order $order): OrderStatus
    {
        $status = $order->getAttribute('status');

        return $status instanceof OrderStatus
            ? $status
            : OrderStatus::from((string) $status);
    }
}
