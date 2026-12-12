<?php

namespace App\Support\Boost;

/** Plain-language labels for the boosting pages. */
final class OrderPresenter
{
    /** @return array{label: string, tone: string, hint: string} */
    public static function status(string $order, ?string $attempt): array
    {
        if ($attempt !== null && in_array($attempt, BoostStates::ATTENTION, true) && in_array($order, BoostStates::ORDER_OPEN, true)) {
            return ['label' => __('Under review'), 'tone' => 'warning', 'hint' => __('We are confirming this order with our provider. You do not need to do anything.')];
        }

        return match ($order) {
            BoostStates::ORDER_PENDING_PAYMENT => ['label' => __('Awaiting payment'), 'tone' => 'warning', 'hint' => __('Waiting for payment.')],
            BoostStates::ORDER_PAID => ['label' => __('Queued'), 'tone' => 'info', 'hint' => __('Paid. Waiting to be sent for delivery.')],
            BoostStates::ORDER_IN_PROGRESS => ['label' => __('In progress'), 'tone' => 'info', 'hint' => __('Delivery has started. Progress updates every few minutes.')],
            BoostStates::ORDER_COMPLETED => ['label' => __('Completed'), 'tone' => 'success', 'hint' => __('Delivered in full.')],
            BoostStates::ORDER_PARTIALLY_REFUNDED => ['label' => __('Partly delivered'), 'tone' => 'warning', 'hint' => __('Part of the order was delivered. The rest was returned to your wallet.')],
            BoostStates::ORDER_REFUNDED => ['label' => __('Refunded'), 'tone' => 'muted', 'hint' => __('This order could not be delivered. The full amount was returned to your wallet.')],
            BoostStates::ORDER_CANCELED => ['label' => __('Canceled'), 'tone' => 'muted', 'hint' => __('This order was not placed.')],
            default => ['label' => ucfirst(str_replace('_', ' ', $order)), 'tone' => 'muted', 'hint' => ''],
        };
    }

    public static function toneClass(string $tone): string
    {
        return match ($tone) {
            'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
            'danger' => 'bg-red-500/10 text-red-600 dark:text-red-400',
            'info' => 'bg-primary-soft text-primary',
            default => 'bg-line/40 text-muted',
        };
    }

    public static function progress(int $delivered, int $quantity): int
    {
        return $quantity < 1 ? 0 : (int) max(0, min(100, floor($delivered * 100 / $quantity)));
    }

    public static function activity(?string $reason): ?string
    {
        return match ($reason) {
            'boost_placed' => __('Order placed and paid'),
            'boost_submitted' => __('Sent for delivery'),
            'boost_retry_next_provider' => __('Moved to another delivery route'),
            'boost_needs_review' => __('Under review'),
            'boost_cancel_requested' => __('Cancellation requested'),
            'boost_completed' => __('Delivered in full'),
            'boost_partial' => __('Partly delivered, remainder refunded'),
            'boost_refunded' => __('Refunded in full'),
            'boost_payment_failed' => __('Payment failed'),
            default => null,
        };
    }
}