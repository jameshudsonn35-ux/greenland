<?php

namespace App\Services\Providers\Proxies\Data;

use App\Enums\ProxyAuthMethod;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyProtocol;
use App\Enums\ProxyType;

final readonly class ProxyProviderCapabilities
{
    /**
     * @param  list<ProxyType>  $proxyTypes
     * @param  list<ProxyPricingModel>  $pricingModels
     * @param  list<ProxyProtocol>  $protocols
     * @param  list<ProxyAuthMethod>  $authMethods
     */
    public function __construct(
        public bool $supportsCatalog = false,
        public bool $supportsUsage = false,
        public bool $supportsTopUp = false,
        public bool $supportsSuspend = false,
        public bool $supportsTermination = true,
        public bool $supportsLookup = false,
        public int $minUsagePollSeconds = 60,
        public array $proxyTypes = [],
        public array $pricingModels = [],
        public array $protocols = [],
        public array $authMethods = [],
    ) {}
}
