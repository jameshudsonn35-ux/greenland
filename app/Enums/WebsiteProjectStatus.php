<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case NeedsInformation = 'needs_information';
    case QuotationPreparation = 'quotation_preparation';
    case QuoteSent = 'quote_sent';
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case InDevelopment = 'in_development';
    case InternalTesting = 'internal_testing';
    case CustomerReview = 'customer_review';
    case RevisionRequested = 'revision_requested';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled], true);
    }

    public function waitingOnCustomer(): bool
    {
        return in_array($this, [self::NeedsInformation, self::QuoteSent, self::AwaitingPayment, self::CustomerReview], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
