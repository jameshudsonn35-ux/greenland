<?php

namespace App\Enums;

enum MarketplaceConversationStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
    case Blocked = 'blocked';
}
