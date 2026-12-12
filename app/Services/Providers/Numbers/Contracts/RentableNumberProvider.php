<?php

namespace App\Services\Providers\Numbers\Contracts;

use App\Services\Providers\Numbers\Data\NumberProviderCapabilities;
use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;
use App\Services\Providers\Numbers\Data\NumberPurchaseResult;
use App\Services\Providers\Numbers\Data\NumberStatusResult;

interface RentableNumberProvider
{
    public function capabilities(): NumberProviderCapabilities;

    public function purchaseRental(NumberPurchaseRequest $request): NumberPurchaseResult;

    public function rentalStatus(string $providerRentalRef): NumberStatusResult;

    public function cancelRental(string $providerRentalRef): NumberStatusResult;

    public function renewRental(string $providerRentalRef, int $additionalHours): NumberPurchaseResult;
}
