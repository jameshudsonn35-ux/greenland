<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyCredentialStatus: string
{
    use EnumHelpers;

    case Active = 'active';
    case Rotated = 'rotated';
    case Revoked = 'revoked';
    case Expired = 'expired';
}