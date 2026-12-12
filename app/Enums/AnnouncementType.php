<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum AnnouncementType: string
{
    use EnumHelpers;

    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Maintenance = 'maintenance';
    case Promo = 'promo';
}