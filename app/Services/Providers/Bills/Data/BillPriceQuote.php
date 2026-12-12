<?php

namespace App\Services\Providers\Bills\Data;

final readonly class BillPriceQuote
{
    public function __construct(
        public string $amount,
        public string $providerCost,
        public string $feeAmount,
        public string $total,
        public string $markupPercent,
        public string $currencyCode,
        public string $providerCostCurrencyCode,
    ) {}
}
