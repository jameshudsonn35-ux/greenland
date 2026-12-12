<?php

namespace Database\Seeders;

use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Providers\Numbers\Adapters\PvapinsAdapter;
use Illuminate\Database\Seeder;

/**
 * Idempotent. Seeds PVAPins DISABLED and not commercially approved: it cannot sell until you
 * set both after getting written resale permission. Only the NAME of the env variable is stored.
 */
class NumberProviderSeeder extends Seeder
{
    public function run(): void
    {
        $provider = Provider::query()->firstOrNew(['slug' => 'pvapins']);

        if (! $provider->exists) {
            $provider->forceFill([
                'name' => 'PVAPins',
                'website_url' => 'https://pvapins.com/',
                'docs_url' => 'https://pvapins.com/api_integrate',
                'adapter_class' => PvapinsAdapter::class,
                'api_version' => 'v1',
                'is_enabled' => false,
                'notes' => 'Temporary numbers (REST v1). No cancel endpoint, no webhooks, USD pricing. Needs written resale permission before commercial_approved_at is set.',
            ])->save();
        } elseif (blank($provider->adapter_class)) {
            $provider->forceFill(['adapter_class' => PvapinsAdapter::class])->save();
        }

        ProviderCapability::query()->firstOrCreate(
            ['provider_id' => $provider->getKey(), 'capability' => 'temporary_numbers', 'country_code' => '*'],
            ['is_enabled' => false, 'priority' => 10],
        );

        $account = ProviderAccount::query()->firstOrNew(['provider_id' => $provider->getKey(), 'environment' => 'production']);
        $account->forceFill([
            'label' => $account->label ?: 'API key',
            'credential_refs' => ['api_key' => 'PVAPINS_API_KEY'],
        ]);

        if (! $account->exists) {
            $account->status = 'unverified';
        }

        $account->save();
    }
}