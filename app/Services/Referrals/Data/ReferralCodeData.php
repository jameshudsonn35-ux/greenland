<?php

namespace App\Services\Referrals\Data;

use Carbon\CarbonImmutable;

final readonly class ReferralCodeData
{
    public function __construct(
        public string $code,
        public int $usesCount,
        public ?int $maxUses,
        public ?CarbonImmutable $expiresAt,
        public ?string $campaign,
    ) {}
}