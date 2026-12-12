<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyEventType: string
{
    use EnumHelpers;

    case Created = 'created';
    case ProviderRequestSent = 'provider_request_sent';
    case ProviderResponseReceived = 'provider_response_received';
    case StatusChanged = 'status_changed';
    case Provisioned = 'provisioned';
    case CredentialsDelivered = 'credentials_delivered';
    case CredentialsRevealed = 'credentials_revealed';
    case CredentialsRotated = 'credentials_rotated';
    case UsageSynced = 'usage_synced';
    case QuotaToppedUp = 'quota_topped_up';
    case Renewed = 'renewed';
    case Suspended = 'suspended';
    case Resumed = 'resumed';
    case Terminated = 'terminated';
    case RefundRequested = 'refund_requested';
    case RefundCompleted = 'refund_completed';
    case ReviewFlagged = 'review_flagged';
    case AdminOverride = 'admin_override';
}