<?php

namespace App\Services\Referrals\Data;

use App\Enums\ReferralRewardStatus;
use App\Support\Money\Money;

final readonly class ReferralRewardLine
{
    public function __construct(
        public Money $amount,
        public ReferralRewardStatus $status,
    ) {}
}