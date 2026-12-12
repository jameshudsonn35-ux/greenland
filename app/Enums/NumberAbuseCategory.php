<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberAbuseCategory: string
{
    use EnumHelpers;

    case Fraud = 'fraud';
    case MassRegistration = 'mass_registration';
    case BanEvasion = 'ban_evasion';
    case Spam = 'spam';
    case UnauthorizedAccess = 'unauthorized_access';
    case Other = 'other';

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
