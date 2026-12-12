<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum TicketStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case AwaitingSupport = 'awaiting_support';
    case AwaitingUser = 'awaiting_user';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function isOpen(): bool
    {
        return ! $this->in([self::Resolved, self::Closed]);
    }
}