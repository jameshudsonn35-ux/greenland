<?php

namespace App\Services\Providers\Proxies;

use App\Services\Providers\Proxies\Contracts\ProxyProvider;
use Illuminate\Contracts\Container\Container;

/** Builds the adapter for a provider API key, only when that API is enabled and fully configured. */
final class ProxyProviderManager
{
    public function __construct(
        private readonly ProxyApiConfig $config,
        private readonly Container $container,
    ) {}

    public function for(string $providerApi): ProxyProvider
    {
        $settings = $this->config->usable($providerApi);
        $class = $settings->adapter;

        if ($class === null || ! is_a($class, ProxyProvider::class, true)) {
            throw ProxyProviderNotConfiguredException::notUsable($providerApi, 'no adapter is implemented for it yet');
        }

        return $this->container->make($class, ['settings' => $settings]);
    }
}