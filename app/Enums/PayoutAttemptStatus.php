<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum PayoutAttemptStatus: string
{
    use EnumHelpers;

    case Started = 'started';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
