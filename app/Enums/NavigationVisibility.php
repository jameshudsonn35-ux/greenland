<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum NavigationVisibility: string
{
    use EnumHelpers;

    case Everyone = 'everyone';
    case Guest = 'guest';
    case Authenticated = 'authenticated';
    case Buyer = 'buyer';
    case Seller = 'seller';
}
