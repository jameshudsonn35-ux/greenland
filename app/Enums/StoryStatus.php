<?php

namespace App\Enums;

enum StoryStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Removed = 'removed';
    case Archived = 'archived';
    case Pending = 'pending';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** @return array<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
