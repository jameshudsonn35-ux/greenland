<?php

namespace App\Services\Providers\Numbers\Contracts;

use App\Services\Providers\Numbers\Data\NumberProviderCapabilities;
use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;
use App\Services\Providers\Numbers\Data\NumberPurchaseResult;
use App\Services\Providers\Numbers\Data\NumberStatusResult;

interface TemporaryNumberProvider
{
    public function capabilities(): NumberProviderCapabilities;

    public function purchaseActivation(NumberPurchaseRequest $request): NumberPurchaseResult;

    public function activationStatus(string $providerActivationRef): NumberStatusResult;

    public function cancelActivation(string $providerActivationRef): NumberStatusResult;

    public function requestAnotherSms(string $providerActivationRef): NumberStatusResult;
}
