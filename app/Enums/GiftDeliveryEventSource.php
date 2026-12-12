<?php

namespace App\Enums;

enum GiftDeliveryEventSource: string
{
    case Staff = 'staff';
    case Provider = 'provider';
    case System = 'system';
}
