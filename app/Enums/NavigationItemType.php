<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum NavigationItemType: string
{
    use EnumHelpers;

    case Route = 'route';
    case Page = 'page';
    case Category = 'category';
    case External = 'external';
}
