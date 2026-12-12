<?php

namespace App\Enums;

enum WalletAccountType: string
{
    // Customer accounts
    case UserAvailable = 'user_available';
    case UserPending = 'user_pending';
    case UserReserved = 'user_reserved';
    // Platform/system accounts
    case OrderHold = 'order_hold';               // restricted liability, only if legally permitted
    case ProviderClearing = 'provider_clearing'; // money in transit at a provider
    case PlatformFees = 'platform_fees';
    case Refunds = 'refunds_payable';
    case Suspense = 'suspense';                  // unmatched or ambiguous items awaiting review
}