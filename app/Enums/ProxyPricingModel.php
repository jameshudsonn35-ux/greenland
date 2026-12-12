<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyPricingModel: string
{
    use EnumHelpers;

    case PerGb = 'per_gb';
    case PerIpTerm = 'per_ip_term';

    public function label(): string
    {
        return match ($this) {
            self::PerGb => 'Per GB (traffic)',
            self::PerIpTerm => 'Per IP (term)',
        };
    }
}