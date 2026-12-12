<?php

namespace App\Services\Fx;

use App\Models\ProviderCapability;
use App\Models\FxProvider;
use App\Services\Fx\Contracts\FxRateProvider;
use Illuminate\Support\Collection;

/** Builds the provider chain from the DATABASE: default first, then by priority. */
class FxProviderRegistry
{
    /**
     * @return Collection<int, array{provider: \App\Models\Provider, capability: ProviderCapability, adapter: FxRateProvider}>
     */
    public function chain(?string $onlySlug = null, bool $includeUnhealthy = false): Collection
    {
        return ProviderCapability::query()
            ->with('provider')
            ->where('capability', 'fx_rates')
            ->where('country_code', '*')
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->orderBy('priority')
            ->get()
            ->filter(function ($cap) use ($includeUnhealthy) {
                $p = $cap->provider;
                $fxProvider = $p ? FxProvider::query()->where('slug', $p->slug)->first() : null;

                return $p && $fxProvider
                    && ($includeUnhealthy
                        ? ($p->is_enabled && ! $p->in_maintenance && $fxProvider->is_active)
                        : ($p->isUsable() && $fxProvider->isUsable()));
            })
            ->filter(fn ($cap) => ! $onlySlug || $cap->provider->slug === $onlySlug)
            ->map(function ($cap) {
                $slug = $cap->provider->slug;
                $class = config("fx.adapters.{$slug}");
                $fxProvider = FxProvider::query()->where('slug', $slug)->first();

                return $class && $fxProvider ? [
                    'provider'   => $cap->provider,
                    'fx_provider' => $fxProvider,
                    'capability' => $cap,
                    'adapter'    => new $class(config("fx.providers.{$slug}", [])),
                ] : null;
            })
            ->filter()
            ->values();
    }
}