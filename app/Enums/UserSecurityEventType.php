<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum UserSecurityEventType: string
{
    use EnumHelpers;

    case LoginSucceeded = 'login_succeeded';
    case LoginFailed = 'login_failed';
    case PasswordChanged = 'password_changed';
    case TwoFactorEnabled = 'two_factor_enabled';
    case TwoFactorDisabled = 'two_factor_disabled';
    case DeviceRegistered = 'device_registered';
    case DeviceRevoked = 'device_revoked';
    case PayoutAccountAdded = 'payout_account_added';
    case PayoutAccountChanged = 'payout_account_changed';
    case PayoutRequested = 'payout_requested';
    case KycSubmitted = 'kyc_submitted';
    case AccountLocked = 'account_locked';
    case SuspiciousActivity = 'suspicious_activity';
}
