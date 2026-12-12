<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyAuthMethod: string
{
    use EnumHelpers;

    case UsernamePassword = 'username_password';
    case IpWhitelist = 'ip_whitelist';

    public function label(): string
    {
        return match ($this) {
            self::UsernamePassword => 'Username and password',
            self::IpWhitelist => 'IP whitelist',
        };
    }
}