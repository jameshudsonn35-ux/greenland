<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelanceRevisionStatus: string
{
    use EnumHelpers;

    case Requested = 'requested';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Delivered = 'delivered';
}
