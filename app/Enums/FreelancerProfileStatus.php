<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelancerProfileStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
