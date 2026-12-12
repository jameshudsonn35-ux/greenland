<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectDomainStatus: string
{
    case Requested = 'requested';
    case Registered = 'registered';
    case Configuring = 'configuring';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
