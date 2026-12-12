<?php

namespace App\Services\Referrals\Data;

final readonly class ReferralOverview
{
    /** @param  array{whatsapp?: string, telegram?: string, x?: string, email?: string}  $shareUrls */
    public function __construct(
        public ReferralProgram $program,
        public ?ReferralCodeData $code,
        public ?string $link,
        public string $shareMessage,
        public array $shareUrls,
        public ReferralStats $stats,
    ) {}
}