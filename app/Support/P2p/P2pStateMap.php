<?php

namespace App\Support\P2p;

/** Every P2P string value this module reads or writes. P2pStateMapTest checks them against your enums. */
final class P2pStateMap
{
    public const AD_ACTIVE = 'active';

    public const SIDE_SELL = 'sell';

    public const PRICE_FIXED = 'fixed';

    public const MERCHANT_APPROVED = 'approved';
}