<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyCatalogSyncTrigger: string
{
    use EnumHelpers;

    case Scheduler = 'scheduler';
    case Admin = 'admin';
}
