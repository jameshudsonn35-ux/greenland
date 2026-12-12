<?php

declare(strict_types=1);

namespace App\Enums;

enum PremiumOrderStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case AwaitingRecipient = 'awaiting_recipient';
    case ManualReview = 'manual_review';
    case Completed = 'completed';
    case Failed = 'failed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Queued => __('In queue'),
            self::Processing => __('Processing'),
            self::AwaitingRecipient => __('Action needed'),
            self::ManualReview => __('Under review'),
            self::Completed => __('Completed'),
            self::Failed => __('Could not be completed'),
            self::Canceled => __('Canceled'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Queued, self::Processing, self::ManualReview => 'info',
            self::AwaitingRecipient => 'warning',
            self::Failed, self::Canceled => 'danger',
        };
    }

    public function description(): string
    {
        return (string) config('premium.copy.statuses.'.$this->value);
    }

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Queued => [self::Processing, self::ManualReview, self::Failed, self::Canceled],
            self::Processing => [self::AwaitingRecipient, self::Completed, self::ManualReview, self::Failed],
            self::AwaitingRecipient => [self::Completed, self::ManualReview, self::Failed],
            self::ManualReview => [self::Processing, self::Completed, self::Failed, self::Canceled],
            self::Completed, self::Failed, self::Canceled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function customerCanCancel(): bool
    {
        return $this === self::Queued;
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [
            self::Queued->value,
            self::Processing->value,
            self::AwaitingRecipient->value,
            self::ManualReview->value,
        ];
    }
}
