<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum DomainOrderStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Registering = 'registering';
    case Active = 'active';
    case TransferPending = 'transfer_pending';
    case RenewalPending = 'renewal_pending';
    case Failed = 'failed';
    case Expired = 'expired';
    case Canceled = 'canceled';
}
