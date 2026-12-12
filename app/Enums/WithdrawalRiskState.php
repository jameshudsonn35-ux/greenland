<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum WithdrawalRiskState: string
{
    use EnumHelpers;

    case None = 'none';
    case Review = 'review';
    case Cleared = 'cleared';
    case Flagged = 'flagged';
}
