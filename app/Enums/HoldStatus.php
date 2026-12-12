<?php

namespace App\Enums;

enum HoldStatus: string
{
    case NotHeld = 'not_held';
    case Held = 'held';
    case ReleaseEligible = 'release_eligible';
    case ReleasePending = 'release_pending';
    case Released = 'released';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case PartiallySettled = 'partially_settled';
    case Disputed = 'disputed';
    case ReconciliationRequired = 'reconciliation_required';
}
