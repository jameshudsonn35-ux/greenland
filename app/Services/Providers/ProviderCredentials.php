<?php

namespace App\Services\Providers;

use App\Models\ProviderAccount;
use RuntimeException;

class ProviderCredentials
{
    /**
     * Resolve one logical credential (e.g. "secret_key") from the environment.
     * Values are returned to server code only. They are never logged or sent to views.
     */
    public function get(ProviderAccount $account, string $name): string
    {
        $envKey = $this->environmentReference($account->credential_refs[$name] ?? null, $account);

        return $this->resolve($envKey, "{$account->provider->slug}:{$name}");
    }

    public function webhookSecret(ProviderAccount $account): string
    {
        $reference = $account->credential_refs['webhook_secret'] ?? $account->webhook_secret_ref;

        return $this->resolve($this->environmentReference($reference, $account), "{$account->provider->slug}:webhook");
    }

    /** @param string|array<string, string>|null $reference */
    private function environmentReference(mixed $reference, ProviderAccount $account): ?string
    {
        if (is_array($reference)) {
            $reference = $reference[$account->environment] ?? null;
        }

        return is_string($reference) ? $reference : null;
    }

    private function resolve(?string $envKey, string $label): string
    {
        if (! $envKey || ! in_array($envKey, config('providers.allowed_env_keys', []), true)) {
            throw new RuntimeException("Credential reference for [{$label}] is missing or not allowlisted.");
        }

        // Use config()-cached values in production. Reading env() directly returns null after `config:cache`.
        $value = config('services_secrets.' . $envKey);

        if ($value === null || $value === '') {
            throw new RuntimeException("Credential [{$label}] is not set in the environment."); // never echo the value
        }

        return $value;
    }
}