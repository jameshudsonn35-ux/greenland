<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberMessageSource: string
{
    use EnumHelpers;

    case Poll = 'poll';
    case Webhook = 'webhook';
    case Admin = 'admin';

    public function label(): string
    {
        return Str::headline($this->name);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
