<?php

namespace App\Services\Referrals\Data;

use App\Support\Money\Money;

final readonly class ReferralStats
{
    /**
     * @param  list<Money>  $earned  Paid rewards, one entry per currency (never empty).
     * @param  list<Money>  $pending  Pending and approved rewards, one entry per currency (never empty).
     * @param  int  $rewardsCounted  Rewards that count toward a per-referrer cap (everything not reversed).
     */
    public function __construct(
        public int $joined,
        public int $qualified,
        public int $waiting,
        public array $earned,
        public array $pending,
        public int $rewardsCounted,
    ) {}
}