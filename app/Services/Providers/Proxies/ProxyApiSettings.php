<?php

namespace App\Services\Providers\Proxies;

use LogicException;

/**
 * One provider API's settings as read from config (which reads .env).
 * Secret values are private and never appear in dumps, logs or serialization (queued jobs must carry the API key name, not this object).
 */
final class ProxyApiSettings
{
    /**
     * @param  array<string, ?string>  $credentials  credential name => secret (null or '' when missing)
     * @param  array<string, string>  $envNames  credential name => environment variable name (safe to display)
     * @param  array<string, mixed>  $options  non-secret settings (for example gateway host and port)
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly bool $enabled,
        public readonly ?string $baseUrl,
        public readonly string $authStyle,
        private readonly array $credentials,
        private readonly array $envNames,
        private readonly array $options = [],
        public readonly ?string $adapter = null,
        public readonly ?string $providerSlug = null,
        public readonly string $accountEnvironment = 'production',
    ) {}

    public function credential(string $name): string
    {
        $value = $this->credentials[$name] ?? null;

        if ($value === null || $value === '') {
            throw ProxyProviderNotConfiguredException::missingCredential($this->key, $this->envNames[$name] ?? $name);
        }

        return $value;
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    /** @return list<string> credential names that have no value */
    public function missing(): array
    {
        $missing = [];

        foreach ($this->credentials as $name => $value) {
            if ($value === null || $value === '') {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    /** @return list<string> environment variable names that still need a value */
    public function missingEnvNames(): array
    {
        $names = array_map(fn (string $name) => $this->envNames[$name] ?? $name, $this->missing());

        if ($this->baseUrl === null || $this->baseUrl === '') {
            $names[] = 'base URL';
        }

        return array_values($names);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== null && $this->baseUrl !== '' && $this->missing() === [];
    }

    /** Enabled AND fully configured. */
    public function isUsable(): bool
    {
        return $this->enabled && $this->isConfigured();
    }

    public function requireUsable(): static
    {
        if (! $this->enabled) {
            throw ProxyProviderNotConfiguredException::notUsable($this->key, 'it is disabled');
        }

        if (! $this->isConfigured()) {
            throw ProxyProviderNotConfiguredException::notUsable($this->key, 'missing '.implode(', ', $this->missingEnvNames()));
        }

        return $this;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'key' => $this->key,
            'enabled' => $this->enabled,
            'configured' => $this->isConfigured(),
        ];
    }

    /** @return never */
    public function __serialize(): array
    {
        throw new LogicException('Proxy API settings hold secrets and must not be serialized. Pass the API key name instead.');
    }
}
