<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum MessageSender: string
{
    use EnumHelpers;

    case User = 'user';
    case Staff = 'staff';
    case System = 'system';
}