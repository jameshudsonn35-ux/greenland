<?php

namespace App\Enums;

enum BillAmountType: string
{
    case Fixed = 'fixed';
    case Variable = 'variable';
}
