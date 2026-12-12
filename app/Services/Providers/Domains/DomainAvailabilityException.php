<?php

namespace App\Services\Providers\Domains;

use RuntimeException;

final class DomainAvailabilityException extends RuntimeException
{
    public function __construct(
        public readonly string $safeCode,
        public readonly ?string $providerSlug = null,
    ) {
        parent::__construct($safeCode);
    }
}
