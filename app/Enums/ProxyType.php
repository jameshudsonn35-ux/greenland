<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum ProxyType: string
{
    use EnumHelpers;

    case Residential = 'residential';
    case Mobile = 'mobile';
    case Datacenter = 'datacenter';
    case StaticIsp = 'static_isp';

    public function label(): string
    {
        return match ($this) {
            self::StaticIsp => 'Static ISP',
            default => Str::headline($this->name),
        };
    }
}