<?php

namespace App\Enums;

enum OrderMessageSenderType: string
{
    case Buyer = 'buyer';
    case Seller = 'seller';
    case Staff = 'staff';
    case System = 'system';
    //
}
