<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxySyncStatus: string
{
    use EnumHelpers;

    case Running = 'running';
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';
}