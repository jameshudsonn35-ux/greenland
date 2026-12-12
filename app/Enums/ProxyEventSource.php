<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyEventSource: string
{
    use EnumHelpers;

    case System = 'system';
    case User = 'user';
    case Admin = 'admin';
    case Webhook = 'webhook';
    case Poller = 'poller';
}