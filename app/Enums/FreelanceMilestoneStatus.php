<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelanceMilestoneStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';
}
