<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum SellerSubscriptionEventType: string
{
    use EnumHelpers;

    case Created = 'created';
    case TrialStarted = 'trial_started';
    case Activated = 'activated';
    case Renewed = 'renewed';
    case PaymentFailed = 'payment_failed';
    case GraceStarted = 'grace_started';
    case PlanChanged = 'plan_changed';
    case CancellationScheduled = 'cancellation_scheduled';
    case Canceled = 'canceled';
    case Expired = 'expired';
    case Reactivated = 'reactivated';
    case PaymentRecovered = 'payment_recovered';
}
