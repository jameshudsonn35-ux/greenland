<?php

namespace App\Services\Providers\Proxies\Adapters;

use App\Enums\ProxyAuthMethod;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyProtocol;
use App\Enums\ProxyType;
use App\Services\Providers\Proxies\Contracts\ProxyProvider;
use App\Services\Providers\Proxies\Data\ProxyCredentialData;
use App\Services\Providers\Proxies\Data\ProxyProviderCapabilities;
use App\Services\Providers\Proxies\Data\ProxyProvisionRequest;
use App\Services\Providers\Proxies\Data\ProxyProvisionResult;
use App\Services\Providers\Proxies\Data\ProxyUsageResult;
use App\Services\Providers\Proxies\ProxyApiSettings;
use App\Services\Providers\Proxies\ProxyProviderException;
use LogicException;

final class LocalProxySandboxAdapter implements ProxyProvider
{
    public function __construct(private readonly ProxyApiSettings $settings)
    {
        $this->assertLocal();
    }

    public function capabilities(): ProxyProviderCapabilities
    {
        return new ProxyProviderCapabilities(
            supportsUsage: true,
            proxyTypes: [ProxyType::Residential],
            pricingModels: [ProxyPricingModel::PerGb],
            protocols: [ProxyProtocol::Http],
            authMethods: [ProxyAuthMethod::UsernamePassword],
        );
    }

    public function healthCheck(): bool
    {
        $this->assertLocal();

        return true;
    }

    public function provision(ProxyProvisionRequest $request): ProxyProvisionResult
    {
        $this->assertLocal();

        $providerReference = 'local-'.substr(hash('sha256', $request->idempotencyKey), 0, 24);

        return ProxyProvisionResult::allocated(
            credentials: [
                new ProxyCredentialData(
                    protocol: ProxyProtocol::Http,
                    host: 'proxy.local.invalid',
                    port: 8080,
                    username: $request->username(),
                    password: $request->password(),
                    label: 'Local simulated proxy',
                    hints: ['notice' => 'Simulation only. This non-routable endpoint does not provide proxy access.'],
                ),
            ],
            providerUserRef: $providerReference,
            providerOrderRef: $providerReference,
            providerCost: '0.010000',
            providerCurrency: 'USD',
            rawStatus: 'local_simulation',
        );
    }

    public function usage(string $providerRef): ProxyUsageResult
    {
        $this->assertLocal();

        return new ProxyUsageResult(usedGb: '0.000000', rawStatus: 'local_simulation');
    }

    public function topUp(string $providerRef, string $quantity): void
    {
        throw ProxyProviderException::unsupported('top up');
    }

    public function suspend(string $providerRef): void
    {
        throw ProxyProviderException::unsupported('suspend');
    }

    public function resume(string $providerRef): void
    {
        throw ProxyProviderException::unsupported('resume');
    }

    public function terminate(string $providerRef): void
    {
        $this->assertLocal();
    }

    private function assertLocal(): void
    {
        if ($this->settings->key !== 'local_sandbox' || ! app()->environment('local')) {
            throw new LogicException('The proxy sandbox adapter is available only in the local application environment.');
        }
    }
}
