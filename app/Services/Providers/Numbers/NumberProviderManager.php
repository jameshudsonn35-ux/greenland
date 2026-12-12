<?php

namespace App\Services\Providers\Numbers;

use App\Exceptions\NumberProviderException;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Services\Providers\Numbers\Contracts\TemporaryNumberProvider;
use App\Services\Providers\ProviderCredentials;

final class NumberProviderManager
{
    public function __construct(private readonly ProviderCredentials $credentials) {}

    /** For anything customer-facing: the provider must be enabled, healthy and commercially approved. */
    public function for(Provider $provider): TemporaryNumberProvider
    {
        if (! $provider->isUsable() || $provider->commercial_approved_at === null) {
            throw new NumberProviderException('provider_unavailable', true);
        }

        return $this->build($provider);
    }

    /** For reading the catalogue before approval (sync only). Never use this to sell. */
    public function forCatalog(Provider $provider): TemporaryNumberProvider
    {
        return $this->build($provider);
    }

    private function build(Provider $provider): TemporaryNumberProvider
    {
        $class = config('providers.allowed_adapters.'.$provider->slug);

        if (! is_string($class)
            || $provider->adapter_class !== $class
            || ! is_subclass_of($class, TemporaryNumberProvider::class)) {
            throw new NumberProviderException('adapter_not_allowed', false);
        }

        $account = ProviderAccount::query()
            ->where('provider_id', $provider->getKey())
            ->where('environment', (string) config("numbers.providers.{$provider->slug}.environment", 'production'))
            ->first();

        if ($account === null) {
            throw new NumberProviderException('account_missing', false);
        }

        return new $class($account, $this->credentials);
    }
}