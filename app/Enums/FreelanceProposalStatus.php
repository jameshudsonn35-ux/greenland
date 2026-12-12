<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelanceProposalStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';
}
