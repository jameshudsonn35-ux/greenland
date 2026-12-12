<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyChargeStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Posted = 'posted';
    case Reversed = 'reversed';
    case Failed = 'failed';
}