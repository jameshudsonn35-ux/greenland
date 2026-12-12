<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyAbuseReportStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case Investigating = 'investigating';
    case ActionTaken = 'action_taken';
    case Dismissed = 'dismissed';
}