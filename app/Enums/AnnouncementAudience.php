<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use App\Models\User;

enum AnnouncementAudience: string
{
    use EnumHelpers;

    case All = 'all';
    case Guests = 'guests';
    case Users = 'users';
    case KycVerified = 'kyc_verified';
    case Staff = 'staff';

    public function allows(?User $user): bool
    {
        return match ($this) {
            self::All => true,
            self::Guests => $user === null,
            self::Users => $user !== null,
            self::KycVerified => $user !== null && $user->kyc_level >= 1,
            self::Staff => $user?->isStaff() ?? false,
        };
    }
}