<?php

namespace App\Services\Providers\Proxies\Contracts;

use App\Services\Providers\Proxies\Data\ProxyProviderCapabilities;
use App\Services\Providers\Proxies\Data\ProxyProvisionRequest;
use App\Services\Providers\Proxies\Data\ProxyProvisionResult;
use App\Services\Providers\Proxies\Data\ProxyUsageResult;
use App\Services\Providers\Proxies\ProxyProviderException;

/**
 * One implementation per provider API (see config/proxies.php).
 *
 * Rules for every adapter:
 *  - Use timeouts. Keep credentials server-side (ProxyApiSettings), never log keys, passwords or raw bodies.
 *  - provision() NEVER retries and never throws for an unclear outcome: return ProxyProvisionResult::ambiguous().
 *  - Operations a provider lacks throw ProxyProviderException::unsupported() (see capabilities()).
 */
interface ProxyProvider
{
    public function capabilities(): ProxyProviderCapabilities;

    /** A cheap authenticated call. Returns false on any failure and never throws. */
    public function healthCheck(): bool;

    public function provision(ProxyProvisionRequest $request): ProxyProvisionResult;

    /** @throws ProxyProviderException */
    public function usage(string $providerRef): ProxyUsageResult;

    /** Add traffic to an existing order. $quantity is a decimal string in GB. @throws ProxyProviderException */
    public function topUp(string $providerRef, string $quantity): void;

    /** @throws ProxyProviderException */
    public function suspend(string $providerRef): void;

    /** @throws ProxyProviderException */
    public function resume(string $providerRef): void;

    /** Idempotent: terminating something already gone must succeed. @throws ProxyProviderException */
    public function terminate(string $providerRef): void;
}