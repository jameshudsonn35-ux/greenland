<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyAbuseReporterType: string
{
    use EnumHelpers;

    case User = 'user';
    case Admin = 'admin';
    case Provider = 'provider';
    case System = 'system';
}
