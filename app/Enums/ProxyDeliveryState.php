<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyDeliveryState: string
{
    use EnumHelpers;

    case NotDelivered = 'not_delivered';
    case Delivered = 'delivered';
    case Revoked = 'revoked';
}