<?php

namespace App\Services\Proxies;

use App\Enums\OrderStatus;
use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyOrderStatus;
use App\Enums\ProxyRefundState;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderEvent;
use App\Models\Refund;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

class ProxySettlementService
{
    public function __construct(private readonly OrderFundsLifecycleService $funds) {}

    public function settleDelivered(ProxyOrder $proxyOrder): void
    {
        DB::transaction(function () use ($proxyOrder): void {
            $lockedProxyOrder = ProxyOrder::query()->lockForUpdate()->findOrFail($proxyOrder->getKey());
            $order = Order::query()->lockForUpdate()->findOrFail($lockedProxyOrder->order_id);

            if ($order->status === OrderStatus::Paid) {
                $order->forceFill([
                    'status' => OrderStatus::Delivered,
                    'delivered_at' => now(),
                    'row_version' => $order->row_version + 1,
                ])->save();

                OrderStateTransition::query()->create([
                    'order_id' => $order->getKey(),
                    'from_state' => OrderStatus::Paid->value,
                    'to_state' => OrderStatus::Delivered->value,
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'reason_code' => 'proxy_credentials_delivered',
                    'metadata' => ['proxy_order_id' => $lockedProxyOrder->getKey()],
                ]);

                OrderItem::query()->whereKey($lockedProxyOrder->order_item_id)
                    ->update(['status' => OrderStateMap::ITEM_DELIVERED]);
            } elseif ($order->status !== OrderStatus::Delivered && $order->status !== OrderStatus::Completed) {
                throw new LogicException('A proxy order cannot settle before its wallet order is delivered.');
            }

            if ($order->status !== OrderStatus::Completed) {
                $this->funds->completeAutomatically($order, 'proxy_credentials_delivered');
            }
        }, attempts: 3);
    }

    public function refundFailed(ProxyOrder $proxyOrder): bool
    {
        $proxyOrder = $proxyOrder->fresh() ?? $proxyOrder;
        $order = Order::query()->findOrFail($proxyOrder->order_id);

        if ($order->status === OrderStatus::Refunded) {
            $this->setRefundState($proxyOrder, ProxyRefundState::Completed, $this->refundId($order));

            return true;
        }

        $state = $proxyOrder->refund_state;

        if ($state === ProxyRefundState::NotApplicable) {
            $this->setRefundState($proxyOrder, ProxyRefundState::Pending);
            $state = ProxyRefundState::Pending;
        }

        if (in_array($state, [ProxyRefundState::Pending, ProxyRefundState::Failed], true)) {
            $this->setRefundState($proxyOrder, ProxyRefundState::Initiated);
        } elseif ($state === ProxyRefundState::Completed) {
            return true;
        } else {
            return false;
        }

        try {
            $this->funds->refundBeforeFulfillmentBySystem($order, 'proxy_provisioning_failed');
        } catch (Throwable $exception) {
            report($exception);
            $this->setRefundState($proxyOrder, ProxyRefundState::Failed);

            return false;
        }

        $this->setRefundState($proxyOrder, ProxyRefundState::Completed, $this->refundId($order));

        return true;
    }

    public function retryDeliveredSettlements(): int
    {
        $count = 0;

        ProxyOrder::query()
            ->whereIn('status', [ProxyOrderStatus::Active->value, ProxyOrderStatus::QuotaExhausted->value])
            ->whereHas('order', fn (Builder $query): Builder => $query->where('status', OrderStatus::Paid->value))
            ->chunkById(100, function ($orders) use (&$count): void {
                foreach ($orders as $order) {
                    try {
                        $this->settleDelivered($order);
                        $count++;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $count;
    }

    public function retryFailedRefunds(): int
    {
        $count = 0;

        ProxyOrder::query()
            ->where('status', ProxyOrderStatus::Failed->value)
            ->whereIn('refund_state', [ProxyRefundState::Pending->value, ProxyRefundState::Failed->value])
            ->chunkById(100, function ($orders) use (&$count): void {
                foreach ($orders as $order) {
                    if ($this->refundFailed($order)) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    private function setRefundState(ProxyOrder $proxyOrder, ProxyRefundState $to, ?int $refundId = null): void
    {
        DB::transaction(function () use ($proxyOrder, $to, $refundId): void {
            $locked = ProxyOrder::query()->lockForUpdate()->findOrFail($proxyOrder->getKey());
            $from = $locked->refund_state;

            if ($from === $to) {
                return;
            }

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Proxy refund state cannot move from {$from->value} to {$to->value}.");
            }

            $attributes = ['refund_state' => $to];

            if ($refundId !== null) {
                $attributes['refund_id'] = $refundId;
            }

            $locked->forceFill($attributes)->save();

            if ($to === ProxyRefundState::Completed) {
                ProxyOrderEvent::record($locked, ProxyEventType::RefundCompleted, [
                    'source' => ProxyEventSource::System,
                    'reason_code' => 'wallet_refund_completed',
                    'metadata' => $refundId !== null ? ['refund_id' => $refundId] : null,
                ]);
            }
        }, attempts: 3);
    }

    private function refundId(Order $order): ?int
    {
        $id = Refund::query()->where('order_id', $order->getKey())->latest('id')->value('id');

        return $id !== null ? (int) $id : null;
    }
}
