<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectMessageSenderType: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case System = 'system';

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
