<?php

namespace App\Services\Referrals\Data;

use App\Enums\ReferralAttributionStatus;
use Carbon\CarbonImmutable;

final readonly class ReferralRow
{
    /** @param  list<ReferralRewardLine>  $rewards */
    public function __construct(
        public int $id,
        public string $name,
        public string $initial,
        public CarbonImmutable $joinedAt,
        public ReferralAttributionStatus $status,
        public string $activity,
        public array $rewards,
        public bool $awaitingReward,
    ) {}
}