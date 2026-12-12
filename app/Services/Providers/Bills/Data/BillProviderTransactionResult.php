<?php

namespace App\Services\Providers\Bills\Data;

use App\Enums\BillOrderStatus;

final readonly class BillProviderTransactionResult
{
    /**
     * @param  array<string, mixed>|null  $fulfillmentData
     */
    public function __construct(
        public BillOrderStatus $status,
        public ?string $providerReference = null,
        public ?string $providerStatus = null,
        public ?string $safeErrorCode = null,
        public ?string $safeFailureReason = null,
        public ?array $fulfillmentData = null,
        public ?int $nextCheckSeconds = null,
    ) {}
}
