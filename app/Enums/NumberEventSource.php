<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum NumberEventSource: string
{
    case System = 'system';
    case Provider = 'provider';
    case Poller = 'poller';
    case Webhook = 'webhook';
    case Admin = 'admin';
    case Customer = 'customer';

    public function label(): string
    {
        return Str::headline($this->name);
    }
}
