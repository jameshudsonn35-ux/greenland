<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteServicePackageLicenseType: string
{
    case Exclusive = 'exclusive';
    case MultiUse = 'multi_use';

    public function label(): string
    {
        return match ($this) {
            self::Exclusive => 'Exclusive',
            self::MultiUse => 'Multi-use',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
