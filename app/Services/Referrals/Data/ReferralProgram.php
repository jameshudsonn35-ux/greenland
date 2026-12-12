<?php

namespace App\Services\Referrals\Data;

use App\Enums\ReferralQualificationType;
use App\Support\Money\Money;

final readonly class ReferralProgram
{
    /** @param  list<string>  $events  Enabled referrals.qualifying_events values. */
    public function __construct(
        public bool $enabled,
        public string $currency,
        public Money $orderReward,
        public Money $sellerReward,
        public array $events,
        public int $holdDays,
        public int $attributionDays,
        public int $maxRewards,
    ) {}

    public function pays(ReferralQualificationType $type): bool
    {
        return in_array($type->value, $this->events, true);
    }

    public function rewardFor(ReferralQualificationType $type): Money
    {
        return match ($type) {
            ReferralQualificationType::FirstCompletedOrder => $this->orderReward,
            ReferralQualificationType::SellerVerified => $this->sellerReward,
        };
    }

    public function hasCap(): bool
    {
        return $this->maxRewards > 0;
    }
}