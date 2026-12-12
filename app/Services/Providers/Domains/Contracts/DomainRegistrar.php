<?php

namespace App\Services\Providers\Domains\Contracts;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

interface DomainRegistrar
{
    /** @return list<string> */
    public function requiredCredentials(): array;

    /**
     * @param  list<string>  $domains
     * @return array<string, DomainAvailabilityResult>
     */
    public function checkAvailability(array $domains): array;
}
