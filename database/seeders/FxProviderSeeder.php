<?php

namespace Database\Seeders;

use App\Models\FxProvider;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Models\Setting;
use App\Services\Fx\Adapters\{CurrencyLayerAdapter, ExchangeRateApiAdapter, ExchangeRateApiOpenAdapter, FixerAdapter, FrankfurterAdapter, OpenExchangeRatesAdapter};
use Illuminate\Database\Seeder;

/**
 * Idempotent. Static details are updated each run; admin choices (enabled, default, priority) are set only
 * when a row is first created, so a re-seed never undoes a manual provider switch.
 */
class FxProviderSeeder extends Seeder
{
    public function run(): void
    {
        $defs = [
            ['frankfurter', 'Frankfurter (ECB reference rates)', 'https://frankfurter.dev', 'https://frankfurter.dev/v1', FrankfurterAdapter::class, 10, null],
            ['exchangerate_api_open', 'ExchangeRate-API (open access)', 'https://www.exchangerate-api.com', 'https://www.exchangerate-api.com/docs/free', ExchangeRateApiOpenAdapter::class, 20, null],
            ['exchangerate_api', 'ExchangeRate-API', 'https://www.exchangerate-api.com', 'https://www.exchangerate-api.com/docs', ExchangeRateApiAdapter::class, 30, 'EXCHANGERATE_API_KEY'],
            ['openexchangerates', 'Open Exchange Rates', 'https://openexchangerates.org', 'https://docs.openexchangerates.org', OpenExchangeRatesAdapter::class, 40, 'OPEN_EXCHANGE_RATES_APP_ID'],
            ['fixer', 'Fixer', 'https://fixer.io', 'https://fixer.io/documentation', FixerAdapter::class, 50, 'FIXER_API_KEY'],
            ['currencylayer', 'currencylayer', 'https://currencylayer.com', 'https://currencylayer.com/documentation', CurrencyLayerAdapter::class, 60, 'CURRENCYLAYER_API_KEY'],
        ];

        foreach ($defs as [$slug, $name, $site, $docs, $adapter, $priority, $envName]) {
            $provider = Provider::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'website_url' => $site, 'docs_url' => $docs, 'adapter_class' => $adapter,
            ]);
            $keyPresent = $envName === null || filled(config("fx.providers.{$slug}.key"));

            if ($provider->wasRecentlyCreated) {
                // Enabled only if it needs no key or its key is already in .env
                $provider->forceFill(['is_enabled' => $keyPresent, 'media_type' => 'icon', 'icon' => 'arrows-right-left'])->save();
            }

            FxProvider::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'adapter_class' => $adapter,
                'base_url' => config("fx.providers.{$slug}.base_url"),
                'is_active' => $provider->is_enabled,
                'priority' => $priority,
            ]);

            ProviderCapability::firstOrCreate(
                ['provider_id' => $provider->id, 'capability' => 'fx_rates', 'country_code' => '*'],
                ['is_enabled' => $provider->is_enabled, 'priority' => $priority]
            );

            if ($envName) {
                // Stores only the NAME of the env variable. The secret itself never enters the database.
                ProviderAccount::updateOrCreate(
                    ['provider_id' => $provider->id, 'environment' => 'production'],
                    ['label' => 'API key', 'credential_refs' => ['api_key' => $envName], 'status' => 'unverified']
                );
            }
        }

        // Free Frankfurter becomes the default only if no default exists yet.
        $hasDefault = ProviderCapability::where('capability', 'fx_rates')->where('country_code', '*')->where('is_default', true)->exists();
        if (! $hasDefault) {
            ProviderCapability::where('capability', 'fx_rates')->where('country_code', '*')
                ->whereHas('provider', fn ($q) => $q->where('slug', 'frankfurter'))
                ->first()?->forceFill(['is_default' => true, 'default_slot' => 'fx_rates:*'])->save();
        }

        // Settings: created once, never overwritten (admins edit these).
        $settings = [
            ['fx.base_currency', 'USD', 'text', 'Base currency for exchange rates'],
            ['fx.max_staleness_minutes', '1560', 'number', 'Maximum age of a rate before it is flagged stale (minutes)'],
            ['fx.max_jump_percent', '20', 'number', 'Flag a rate as suspect if it moves more than this percent'],
            ['fx.quote_ttl_seconds', '300', 'number', 'Lifetime of a transaction FX quote (seconds)'],
            ['fx.display_markup_percent', '0', 'number', 'Markup shown on quotes. Must be disclosed to users'],
            ['fx.transaction_rates_enabled', '0', 'boolean', 'Allow stored reference rates to price real transactions (keep OFF until approved)'],
        ];
        foreach ($settings as $i => [$key, $value, $type, $label]) {
            Setting::firstOrCreate(['key' => $key], [
                'value' => $value, 'default_value' => $value, 'type' => $type, 'group' => 'fx',
                'label' => $label, 'is_public' => false, 'sort_order' => $i,
            ]);
        }

        $this->command?->info('FX providers seeded. Default: ' . (ProviderCapability::where('capability', 'fx_rates')->where('is_default', true)->first()?->provider?->slug ?? 'none'));
    }
}