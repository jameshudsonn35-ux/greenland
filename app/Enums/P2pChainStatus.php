<?php

namespace App\Enums;

enum P2pChainStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    //
}
