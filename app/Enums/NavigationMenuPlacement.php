<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum NavigationMenuPlacement: string
{
    use EnumHelpers;

    case Header = 'header';
    case Footer = 'footer';
    case Customer = 'customer';
    case Seller = 'seller';
}
