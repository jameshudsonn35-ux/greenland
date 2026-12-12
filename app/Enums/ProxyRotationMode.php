<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyRotationMode: string
{
    use EnumHelpers;

    case Rotating = 'rotating';
    case Sticky = 'sticky';
    case Static = 'static';
}