<?php

namespace App\Services\Providers\Bills\Data;

use App\Enums\BillAmountType;
use App\Enums\BillPaymentType;

final readonly class BillCatalogItem
{
    /**
     * @param  list<array{name: string, label: string, type: string, required: bool, pattern?: string}>  $customerFields
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public BillPaymentType $service,
        public string $billerCode,
        public string $billerName,
        public string $providerProductCode,
        public string $name,
        public BillAmountType $amountType,
        public string $currencyCode,
        public ?string $providerCostCurrencyCode = null,
        public ?string $fixedAmount = null,
        public ?string $minimumAmount = null,
        public ?string $maximumAmount = null,
        public ?string $providerCostFixed = null,
        public ?string $providerCostRate = null,
        public ?string $serviceFeeFixed = null,
        public ?string $serviceFeePercent = null,
        public ?string $description = null,
        public array $customerFields = [],
        public bool $requiresValidation = false,
        public array $meta = [],
    ) {}
}
