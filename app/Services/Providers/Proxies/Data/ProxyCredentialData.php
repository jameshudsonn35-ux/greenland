<?php

namespace App\Services\Providers\Proxies\Data;

use App\Enums\ProxyProtocol;
use LogicException;

/** A customer-facing proxy login. Holds secrets: hidden from dumps, never serializable. */
final class ProxyCredentialData
{
    /** @param array<string, string> $hints non-secret usage hints shown to the customer */
    public function __construct(
        public readonly ProxyProtocol $protocol,
        public readonly string $host,
        public readonly int $port,
        private readonly string $username,
        private readonly string $password,
        public readonly ?string $label = null,
        public readonly ?string $ipAddressMasked = null,
        public readonly array $hints = [],
    ) {}

    public function username(): string
    {
        return $this->username;
    }

    public function password(): string
    {
        return $this->password;
    }

    /** @return array<string, mixed> the payload stored encrypted in proxy_credentials.credentials */
    public function secretPayload(): array
    {
        return [
            'username' => $this->username,
            'password' => $this->password,
            'hints' => $this->hints,
        ];
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['protocol' => $this->protocol->value, 'host' => $this->host, 'port' => $this->port];
    }

    /** @return never */
    public function __serialize(): array
    {
        throw new LogicException('Proxy credentials must not be serialized.');
    }
}