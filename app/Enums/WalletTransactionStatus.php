<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum WalletTransactionStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Posted = 'posted';
    case Failed = 'failed';
    case Reversed = 'reversed';
}
