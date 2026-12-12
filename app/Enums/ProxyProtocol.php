<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyProtocol: string
{
    use EnumHelpers;

    case Http = 'http';
    case Https = 'https';
    case Socks5 = 'socks5';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP',
            self::Https => 'HTTPS',
            self::Socks5 => 'SOCKS5',
        };
    }
}