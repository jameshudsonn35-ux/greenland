<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ChatRole: string
{
    use EnumHelpers;

    case User = 'user';
    case Assistant = 'assistant';
    case System = 'system';
}
