<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteQuotationStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Viewed = 'viewed';
    case Accepted = 'accepted';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Superseded = 'superseded';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Sent, self::Viewed], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
