<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum TaxCalculationSource: string
{
    use EnumHelpers;

    case Provider = 'provider';
    case Platform = 'platform';
    case Manual = 'manual';
}
