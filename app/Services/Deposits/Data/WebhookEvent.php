<?php

namespace App\Services\Deposits\Data;

final readonly class WebhookEvent
{
    /**
     * @param list<WebhookEvent> $batch
     */
    public function __construct(
        public string $eventId,
        public string $type,
        public ?string $reference,    // null = an event we do not act on
        public ?string $providerTxId,
        public ?VerifiedPayment $verifiedPayment = null,
        public array $batch = [],
    ) {}
}