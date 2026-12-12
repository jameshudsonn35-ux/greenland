<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum SellerPlanSubscriptionStatus: string
{
    use EnumHelpers;

    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Grace = 'grace';
    case Canceled = 'canceled';
    case Expired = 'expired';
}
