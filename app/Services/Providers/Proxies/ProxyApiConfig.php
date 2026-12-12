<?php

namespace App\Services\Providers\Proxies;

use App\Services\Providers\Proxies\Contracts\ProxyProvider;

final class ProxyApiConfig
{
    /** @return array<string, ProxyApiSettings> */
    public function apis(): array
    {
        $apis = [];

        foreach ((array) config('proxies.apis', []) as $key => $settings) {
            $apis[(string) $key] = $this->build((string) $key, (array) $settings);
        }

        return $apis;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, (array) config('proxies.apis', []));
    }

    public function get(string $key): ProxyApiSettings
    {
        $settings = ((array) config('proxies.apis', []))[$key] ?? null;

        if (! is_array($settings)) {
            throw ProxyProviderNotConfiguredException::unknownApi($key);
        }

        return $this->build($key, $settings);
    }

    /** Settings that are enabled and complete, or an exception naming what is missing. */
    public function usable(string $key): ProxyApiSettings
    {
        return $this->get($key)->requireUsable();
    }

    /** @return array<string, ProxyApiSettings> APIs with an enabled, configured, implemented adapter */
    public function usableApis(): array
    {
        return array_filter($this->apis(), fn (ProxyApiSettings $settings): bool => $settings->isUsable()
            && $settings->adapter !== null
            && filled($settings->providerSlug)
            && is_a($settings->adapter, ProxyProvider::class, true));
    }

    /** @param array<string, mixed> $settings */
    private function build(string $key, array $settings): ProxyApiSettings
    {
        $enabled = (bool) ($settings['enabled'] ?? false);

        if ($key === 'local_sandbox' && ! app()->environment('local')) {
            $enabled = false;
        }

        return new ProxyApiSettings(
            key: $key,
            label: (string) ($settings['label'] ?? $key),
            enabled: $enabled,
            baseUrl: isset($settings['base_url']) ? (string) $settings['base_url'] : null,
            authStyle: (string) ($settings['auth'] ?? 'unverified'),
            credentials: (array) ($settings['credentials'] ?? []),
            envNames: (array) ($settings['env'] ?? []),
            options: (array) ($settings['options'] ?? []),
            adapter: isset($settings['adapter']) ? (string) $settings['adapter'] : null,
            providerSlug: isset($settings['provider_slug']) ? (string) $settings['provider_slug'] : null,
            accountEnvironment: (string) ($settings['account_environment'] ?? 'production'),
        );
    }
}
