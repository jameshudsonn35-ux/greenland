<?php

namespace App\Enums;

enum P2pAdStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Paused = 'paused';
    case Closed = 'closed';
    case Suspended = 'suspended';
    //
}
