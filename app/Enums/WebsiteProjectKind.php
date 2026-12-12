<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectKind: string
{
    case ReadyMade = 'ready_made';
    case Custom = 'custom';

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
