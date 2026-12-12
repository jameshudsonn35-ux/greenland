<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum SellerReportContext: string
{
    use EnumHelpers;

    case Marketplace = 'marketplace';
    case P2p = 'p2p';
    case GiftCard = 'gift_card';
}
