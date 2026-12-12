<?php

namespace App\Services\Providers\Numbers\Data;

use DateTimeImmutable;

final readonly class NumberProviderMessage
{
    public function __construct(
        public ?string $providerMessageRef,
        public ?string $sender,
        public ?string $body,
        public ?string $code,
        public DateTimeImmutable $receivedAt,
    ) {}
}
