<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberActivationStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Requesting = 'requesting';
    case WaitingForSms = 'waiting_sms';
    case SmsReceived = 'sms_received';
    case WaitingForRetry = 'waiting_retry';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Banned = 'banned';
    case Failed = 'failed';
    case NeedsReview = 'needs_review';

    public function label(): string
    {
        return match ($this) {
            self::WaitingForSms => 'Waiting for SMS',
            self::WaitingForRetry => 'Waiting for another SMS',
            self::SmsReceived => 'Code received',
            self::NeedsReview => 'Needs review',
            default => Str::headline($this->name),
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Requesting, self::Cancelled, self::Failed],
            self::Requesting => [self::WaitingForSms, self::Failed, self::NeedsReview],
            self::WaitingForSms => [self::SmsReceived, self::Cancelled, self::Expired, self::Banned, self::Failed, self::NeedsReview],
            self::SmsReceived => [self::Completed, self::WaitingForRetry, self::Expired, self::Banned, self::NeedsReview],
            self::WaitingForRetry => [self::SmsReceived, self::Completed, self::Expired, self::Failed, self::NeedsReview],
            self::NeedsReview => [self::WaitingForSms, self::SmsReceived, self::Completed, self::Cancelled, self::Expired, self::Banned, self::Failed],
            self::Completed, self::Cancelled, self::Expired, self::Banned, self::Failed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function shouldPoll(): bool
    {
        return in_array($this, [self::WaitingForSms, self::SmsReceived, self::WaitingForRetry], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
