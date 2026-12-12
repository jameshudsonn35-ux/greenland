<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteServicePackageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unavailable = 'unavailable';
    case Archived = 'archived';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function isPurchasable(): bool
    {
        return $this === self::Published;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
