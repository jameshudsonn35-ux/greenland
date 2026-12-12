<?php

namespace App\Services\Providers\Numbers\Data;

use InvalidArgumentException;

final readonly class NumberProviderCapabilities
{
    public function __construct(
        public bool $supportsActivations,
        public bool $supportsRentals,
        public bool $supportsWebhooks = false,
        public int $minimumPollIntervalSeconds = 5,
    ) {
        if ($minimumPollIntervalSeconds < 1) {
            throw new InvalidArgumentException('The minimum poll interval must be at least one second.');
        }
    }
}
