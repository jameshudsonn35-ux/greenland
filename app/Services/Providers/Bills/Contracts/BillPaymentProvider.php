<?php

namespace App\Services\Providers\Bills\Contracts;

use App\Enums\BillPaymentType;
use App\Models\BillOrder;
use App\Models\BillProduct;
use App\Models\Country;
use App\Models\ProviderAccount;
use App\Services\Providers\Bills\Data\BillCatalogItem;
use App\Services\Providers\Bills\Data\BillCustomerValidationResult;
use App\Services\Providers\Bills\Data\BillProviderTransactionResult;

interface BillPaymentProvider
{
    /** @return list<string> Logical credential keys required by this adapter. */
    public function requiredCredentials(): array;

    /** @return list<BillPaymentType> */
    public function supportedServices(): array;

    /** @return iterable<BillCatalogItem> */
    public function fetchCatalog(
        ProviderAccount $account,
        Country $country,
        BillPaymentType $service,
    ): iterable;

    /** @param array<string, string> $customerData */
    public function validateCustomer(
        ProviderAccount $account,
        BillProduct $product,
        array $customerData,
    ): BillCustomerValidationResult;

    public function purchase(
        ProviderAccount $account,
        BillOrder $order,
        string $idempotencyKey,
    ): BillProviderTransactionResult;

    public function queryTransaction(
        ProviderAccount $account,
        BillOrder $order,
    ): BillProviderTransactionResult;
}
