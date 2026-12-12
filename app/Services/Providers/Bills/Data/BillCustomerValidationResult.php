<?php

namespace App\Services\Providers\Bills\Data;

final readonly class BillCustomerValidationResult
{
    /**
     * @param  array<string, string>  $confirmedDetails
     */
    public function __construct(
        public bool $valid,
        public array $confirmedDetails = [],
        public ?string $safeErrorCode = null,
    ) {}
}
