<?php

namespace App\Services\Providers\Domains;

use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Providers\Domains\Contracts\DomainRegistrar;
use App\Services\Providers\Domains\Data\DomainAvailabilityResult;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Contracts\Container\Container;
use RuntimeException;

final class DomainAvailabilityManager
{
    public function __construct(
        private readonly ProviderCredentials $credentials,
        private readonly Container $container,
    ) {}

    /**
     * @param  list<string>  $domains
     * @return array<string, DomainAvailabilityResult>
     */
    public function check(array $domains): array
    {
        if ($domains === []) {
            return [];
        }

        $providerSlug = trim((string) config('domains.provider_slug', ''));
        $query = ProviderCapability::query()
            ->with('provider')
            ->where('capability', 'domain_registration')
            ->where('country_code', '*')
            ->where('is_enabled', true);

        if ($providerSlug !== '') {
            $query->whereHas('provider', fn ($providerQuery) => $providerQuery->where('slug', $providerSlug));
        } else {
            $query->where('is_default', true);
        }

        $capability = $query->first();

        if ($capability === null || ! $capability->provider->isUsable()) {
            throw new DomainAvailabilityException('provider_unavailable', $providerSlug !== '' ? $providerSlug : null);
        }

        $provider = $capability->provider;
        $adapter = $this->adapterClass($provider);

        if ($adapter === null) {
            throw new DomainAvailabilityException('adapter_not_allowed', $provider->slug);
        }

        $account = $this->account($provider);

        if ($account === null) {
            throw new DomainAvailabilityException('provider_account_missing', $provider->slug);
        }

        $registrar = $this->container->make($adapter, ['account' => $account]);

        if (! $registrar instanceof DomainRegistrar) {
            throw new DomainAvailabilityException('adapter_not_allowed', $provider->slug);
        }

        return $this->complete($domains, $registrar->checkAvailability($domains), $provider->slug);
    }

    public function isConfigured(Provider $provider): bool
    {
        $adapter = $this->adapterClass($provider);
        $account = $this->account($provider);

        if ($adapter === null || $account === null) {
            return false;
        }

        $registrar = $this->container->make($adapter, ['account' => $account]);

        if (! $registrar instanceof DomainRegistrar) {
            return false;
        }

        $requiredCredentials = $registrar->requiredCredentials();

        foreach ($requiredCredentials as $name) {
            try {
                $this->credentials->get($account, $name);
            } catch (RuntimeException) {
                return false;
            }
        }

        return $requiredCredentials !== [];
    }

    private function adapterClass(Provider $provider): ?string
    {
        $adapter = config('providers.allowed_adapters.'.$provider->slug);

        if (! is_string($adapter)
            || $provider->adapter_class !== $adapter
            || ! is_subclass_of($adapter, DomainRegistrar::class)) {
            return null;
        }

        return $adapter;
    }

    private function account(Provider $provider): ?ProviderAccount
    {
        return ProviderAccount::query()
            ->where('provider_id', $provider->getKey())
            ->where('environment', 'production')
            ->first();
    }

    /**
     * @param  list<string>  $domains
     * @param  array<string, mixed>  $results
     * @return array<string, DomainAvailabilityResult>
     */
    private function complete(array $domains, array $results, string $providerSlug): array
    {
        foreach ($domains as $domain) {
            if (! ($results[$domain] ?? null) instanceof DomainAvailabilityResult) {
                throw new DomainAvailabilityException('incomplete_provider_response', $providerSlug);
            }
        }

        return array_intersect_key($results, array_flip($domains));
    }
}
