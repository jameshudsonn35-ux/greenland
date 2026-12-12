<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectRevisionStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Declined = 'declined';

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
