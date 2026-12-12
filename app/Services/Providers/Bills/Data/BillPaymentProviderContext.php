<?php

namespace App\Services\Providers\Bills\Data;

use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Providers\Bills\Contracts\BillPaymentProvider;

final readonly class BillPaymentProviderContext
{
    public function __construct(
        public ProviderCapability $capability,
        public Provider $provider,
        public ProviderAccount $account,
        public BillPaymentProvider $adapter,
    ) {}
}
