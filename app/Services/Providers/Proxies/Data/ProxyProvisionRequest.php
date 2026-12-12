<?php

namespace App\Services\Providers\Proxies\Data;

use App\Enums\ProxyPricingModel;
use App\Enums\ProxyType;
use LogicException;

/** What an adapter needs to create one proxy order. Holds the chosen login, so it is secret-bearing. */
final class ProxyProvisionRequest
{
    public function __construct(
        public readonly string $idempotencyKey,
        public readonly string $orderReference,
        public readonly string $providerSku,
        public readonly ProxyType $proxyType,
        public readonly ProxyPricingModel $pricingModel,
        public readonly string $quantity,          // decimal string: GB or number of IPs, never a float
        public readonly int $bytesPerGb,
        public readonly ?string $countryIso2,
        public readonly ?int $termDays,
        private readonly string $username,
        private readonly string $password,
    ) {}

    public function username(): string
    {
        return $this->username;
    }

    public function password(): string
    {
        return $this->password;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'orderReference' => $this->orderReference,
            'providerSku' => $this->providerSku,
            'quantity' => $this->quantity,
        ];
    }

    /** @return never */
    public function __serialize(): array
    {
        throw new LogicException('Proxy provision requests carry credentials and must not be serialized.');
    }
}