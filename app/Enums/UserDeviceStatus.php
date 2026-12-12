<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum UserDeviceStatus: string
{
    use EnumHelpers;

    case Active = 'active';
    case Revoked = 'revoked';
}
