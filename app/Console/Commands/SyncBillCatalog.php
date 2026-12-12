<?php

namespace App\Console\Commands;

use App\Enums\BillPaymentType;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Bills\BillCatalogSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bill:catalog:sync {provider} {country} {service}')]
#[Description('Synchronize one provider bill catalog for a country and service')]
class SyncBillCatalog extends Command
{
    public function handle(BillCatalogSyncService $catalogs): int
    {
        $provider = Provider::query()->where('slug', $this->argument('provider'))->first();
        $country = Country::query()
            ->where('iso2', strtoupper((string) $this->argument('country')))
            ->where('is_active', true)
            ->first();
        $service = BillPaymentType::tryFrom((string) $this->argument('service'));

        if ($provider === null || $country === null || $service === null) {
            $this->error('A valid provider slug, active country code, and bill service are required.');

            return self::FAILURE;
        }

        $capability = ProviderCapability::query()
            ->where('provider_id', $provider->getKey())
            ->where('country_code', strtoupper((string) $country->iso2))
            ->where('capability', $service->capability())
            ->first();

        $account = ProviderAccount::query()
            ->where('provider_id', $provider->getKey())
            ->where('environment', config('bill-payments.provider_environment'))
            ->where('status', 'valid')
            ->first();

        if ($capability === null || $account === null) {
            $this->error('The provider has no matching bill capability or valid account for the configured environment.');

            return self::FAILURE;
        }

        $count = $catalogs->sync($provider, $account, $capability);

        $this->info("Synchronized {$count} bill products for {$provider->slug} in {$country->iso2}.");

        return self::SUCCESS;
    }
}
