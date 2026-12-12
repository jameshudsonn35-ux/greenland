<?php

namespace App\Services\Boost;

use App\Models\ProviderAccount;
use App\Services\Boost\Contracts\SocialEngagementProvider;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Finds the right provider. Switching your default provider is a database change, not a code change. */
final class BoostProviderManager
{
    /** @var array<string, SocialEngagementProvider> */
    private array $resolved = [];

    public function __construct(private readonly ProviderCredentials $credentials) {}

    /**
     * Enabled engagement-provider candidates, including providers that are not yet approved for sales.
     *
     * @return list<object{slug: string, name: string, adapter_class: string, is_default: bool|int, priority: int, health_status: string, in_maintenance: bool|int, commercial_approved_at: string|null}>
     */
    public function candidates(): array
    {
        return DB::table('provider_capabilities as c')
            ->join('providers as p', 'p.id', '=', 'c.provider_id')
            ->where('c.capability', (string) config('boost.capability', 'social_engagement'))
            ->where('c.country_code', '*')
            ->where('c.is_enabled', true)
            ->where('p.is_enabled', true)
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.adapter_class')
            ->orderByDesc('c.is_default')->orderBy('c.priority')->orderBy('p.slug')
            ->get([
                'p.slug', 'p.name', 'p.adapter_class', 'p.health_status', 'p.in_maintenance', 'p.commercial_approved_at',
                'c.is_default', 'c.priority',
            ])
            ->all();
    }

    /**
     * @return list<object{slug: string, name: string, adapter_class: string, is_default: bool|int, priority: int, health_status: string, in_maintenance: bool|int, commercial_approved_at: string|null}>
     */
    public function orderableCandidates(): array
    {
        return array_values(array_filter($this->candidates(), fn (object $candidate): bool => $candidate->commercial_approved_at !== null
            && ! (bool) $candidate->in_maintenance
            && \in_array($candidate->health_status, ['healthy', 'degraded', 'unknown'], true)
            && $this->isConfigured($candidate->slug)));
    }

    public function isConfigured(string $slug): bool
    {
        return $this->configuration($slug) !== null;
    }

    /** @throws BoostProviderException */
    public function provider(string $slug): SocialEngagementProvider
    {
        return $this->resolved[$slug] ??= $this->make($slug);
    }

    /** The first configured provider in priority order: your default, or the next one if it is not configured. */
    public function default(): ?SocialEngagementProvider
    {
        foreach ($this->orderableCandidates() as $candidate) {
            return $this->provider($candidate->slug);
        }

        return null;
    }

    private function make(string $slug): SocialEngagementProvider
    {
        $configuration = $this->configuration($slug);

        if ($configuration === null) {
            throw BoostProviderException::notConfigured($slug);
        }

        return app()->make($configuration['adapter'], ['slug' => $slug, 'config' => $configuration['config']]);
    }

    /**
     * @return array{adapter: class-string<SocialEngagementProvider>, config: array<string, mixed>}|null
     */
    private function configuration(string $slug): ?array
    {
        $adapter = config("providers.allowed_adapters.{$slug}");

        if (! \is_string($adapter) || ! is_a($adapter, SocialEngagementProvider::class, true)) {
            return null;
        }

        $provider = DB::table('providers')
            ->where('slug', $slug)
            ->where('adapter_class', $adapter)
            ->where('is_enabled', true)
            ->whereNull('deleted_at')
            ->first(['id']);

        if ($provider === null) {
            return null;
        }

        $account = ProviderAccount::query()
            ->where('provider_id', $provider->id)
            ->where('environment', (string) config("boost.providers.{$slug}.environment", 'production'))
            ->first();

        if ($account === null) {
            return null;
        }

        try {
            $apiUrl = trim($this->credentials->get($account, 'api_url'));
            $apiKey = $this->credentials->get($account, 'api_key');
        } catch (RuntimeException) {
            return null;
        }

        if ($apiKey === '' || ! str_starts_with($apiUrl, 'https://')) {
            return null;
        }

        $providerConfig = (array) config("boost.providers.{$slug}", []);

        return [
            'adapter' => $adapter,
            'config' => [
                'api_url' => $apiUrl,
                'api_key' => $apiKey,
                'currency' => $providerConfig['currency'] ?? 'USD',
                'features' => $providerConfig['features'] ?? [],
            ],
        ];
    }
}