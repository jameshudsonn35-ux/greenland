<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberEventType: string
{
    use EnumHelpers;

    case Created = 'created';
    case ProviderRequestSent = 'provider_request_sent';
    case ProviderResponseReceived = 'provider_response_received';
    case StatusChanged = 'status_changed';
    case MessageReceived = 'message_received';
    case RetryRequested = 'retry_requested';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case RefundRequested = 'refund_requested';
    case RefundCompleted = 'refund_completed';
    case ReviewFlagged = 'review_flagged';
    case AdminOverride = 'admin_override';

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
