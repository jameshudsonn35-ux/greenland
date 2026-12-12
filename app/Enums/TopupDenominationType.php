<?php

namespace App\Enums;

enum TopupDenominationType: string
{
    case Fixed = 'fixed';
    case Range = 'range';
}
