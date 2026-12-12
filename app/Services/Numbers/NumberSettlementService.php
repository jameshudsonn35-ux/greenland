<?php

namespace App\Services\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Enums\NumberRefundState;
use App\Enums\OrderStatus;
use App\Models\NumberActivation;
use App\Models\NumberActivationEvent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\Refund;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/**
 * Exactly one terminal money outcome per order: release (code delivered) or refund (no code).
 * Both lock the order row; the refund path requires status Paid, the release path moves it on, so they cannot both win.
 */
final class NumberSettlementService
{
    public function __construct(
        private readonly OrderFundsLifecycleService $funds,
        private readonly NumberTransitionService $transitions,
    ) {}

    /** The code arrived: mark delivered and release the held funds to platform revenue. Safe to call twice. */
    public function settleDelivered(NumberActivation $activation): void
    {
        DB::transaction(function () use ($activation): void {
            $order = Order::query()->lockForUpdate()->findOrFail($activation->order_id);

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
                    'reason_code' => 'number_code_delivered',
                    'metadata' => ['number_activation_id' => $activation->getKey()],
                ]);

                OrderItem::query()->whereKey($activation->order_item_id)->update(['status' => OrderStateMap::ITEM_DELIVERED]);
            }

            $this->funds->completeAutomatically($order, 'number_code_delivered');
        }, 3);

        $fresh = NumberActivation::query()->findOrFail($activation->getKey());

        if ($fresh->status === NumberActivationStatus::SmsReceived) {
            $this->transitions->transitionActivation($fresh, NumberActivationStatus::Completed, [
                'source' => NumberEventSource::System,
                'reason_code' => 'funds_released',
            ]);
        }
    }

    /**
     * No code was delivered: return the full amount to the buyer's wallet.
     *
     * @return bool true when the refund is complete; false when it failed and will be retried by numbers:process
     */
    public function refundUndelivered(NumberActivation $activation, string $reason): bool
    {
        $order = Order::query()->findOrFail($activation->order_id);

        if ($order->status === OrderStatus::Refunded) {
            $this->setRefundState($activation, NumberRefundState::Completed, $this->refundId($order));

            return true;
        }

        $this->prepareRefund($activation);

        try {
            $this->funds->refundBeforeFulfillmentBySystem($order, $reason);
        } catch (Throwable $e) {
            report($e);
            $this->setRefundState($activation, NumberRefundState::Failed);

            return false;
        }

        $this->setRefundState($activation, NumberRefundState::Completed, $this->refundId($order));
        NumberActivationEvent::record($activation, NumberEventType::RefundCompleted, ['source' => NumberEventSource::System, 'reason_code' => $reason]);

        return true;
    }

    private function prepareRefund(NumberActivation $activation): void
    {
        $state = NumberActivation::query()->findOrFail($activation->getKey())->refund_state;

        if ($state === NumberRefundState::NotApplicable) {
            $this->setRefundState($activation, NumberRefundState::Pending);
            NumberActivationEvent::record($activation, NumberEventType::RefundRequested, ['source' => NumberEventSource::System]);
            $state = NumberRefundState::Pending;
        }

        if (in_array($state, [NumberRefundState::Pending, NumberRefundState::Failed], true)) {
            $this->setRefundState($activation, NumberRefundState::Initiated);
        }
    }

    private function setRefundState(NumberActivation $activation, NumberRefundState $to, ?int $refundId = null): void
    {
        DB::transaction(function () use ($activation, $to, $refundId): void {
            $locked = NumberActivation::query()->lockForUpdate()->findOrFail($activation->getKey());
            $from = $locked->refund_state;

            if ($from === $to) {
                return;
            }

            if (! $from->canTransitionTo($to)) {
                throw new LogicException("Refund state cannot move from {$from->value} to {$to->value}.");
            }

            $attributes = ['refund_state' => $to];

            if ($refundId !== null) {
                $attributes['refund_id'] = $refundId;
            }

            $locked->forceFill($attributes)->save();
        });
    }

    private function refundId(Order $order): ?int
    {
        $id = Refund::query()->where('order_id', $order->getKey())->latest('id')->value('id');

        return $id !== null ? (int) $id : null;
    }
}