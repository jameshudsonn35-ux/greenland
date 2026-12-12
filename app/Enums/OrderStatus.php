<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case SellerAccepted = 'seller_accepted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case AwaitingBuyerConfirmation = 'awaiting_buyer_confirmation';
    case Disputed = 'disputed';
    case Overdue = 'overdue';
    case Completed = 'completed';
    case CancellationRequested = 'cancellation_requested';
    case RefundPending = 'refund_pending';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Canceled = 'canceled';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Refunded, self::Canceled], true);
    }
}