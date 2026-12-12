<?php

namespace App\Console\Commands;

use App\Exceptions\NumberProviderException;
use App\Models\Country;
use App\Models\NumberService;
use App\Models\Provider;
use App\Services\Providers\Numbers\Adapters\PvapinsAdapter;
use App\Services\Providers\Numbers\NumberProviderManager;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncPvapinsCatalog extends Command
{
    protected $signature = 'numbers:sync-pvapins {--dry-run : show what would change without writing}';

    protected $description = 'Import PVAPins routes for your allowed countries and active apps as DRAFT offers (never published automatically).';

    public function handle(NumberProviderManager $manager): int
    {
        $provider = Provider::query()->where('slug', 'pvapins')->first();

        if ($provider === null) {
            $this->error('Run: php artisan db:seed --class=NumberProviderSeeder');

            return self::FAILURE;
        }

        try {
            $adapter = $manager->forCatalog($provider);
        } catch (NumberProviderException $e) {
            $this->error('Provider is not usable: '.$e->safeErrorCode);

            return self::FAILURE;
        }

        if (! $adapter instanceof PvapinsAdapter) {
            $this->error('Unexpected adapter.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $remote = collect($adapter->services());
        $hints = (array) config('numbers.providers.pvapins.service_names', []);
        $allowed = array_values(array_unique(array_map('strtoupper', (array) setting('numbers.country_allowlist', []))));
        $markup = max(0, (int) config('numbers.pricing.markup_percent', 60));
        $floor = (string) config('numbers.pricing.minimum_sell_price', '0.10');
        $created = $updated = $hidden = 0;

        foreach (NumberService::query()->where('is_active', true)->get() as $service) {
            $name = $hints[$service->slug] ?? $service->name;
            $match = $remote->first(fn (array $row) => strcasecmp($row['name'], $name) === 0);

            if ($match === null) {
                $this->warn("No PVAPins service named \"{$name}\" for {$service->slug}. Skipped.");

                continue;
            }

            foreach ($allowed as $iso) {
                $country = Country::query()->where('iso2', $iso)->first();

                if ($country === null) {
                    $this->warn("Country {$iso} is not in your countries table. Skipped.");

                    continue;
                }

                usleep(1_200_000); // stay inside the documented per-minute limits

                try {
                    $operators = $adapter->operators($iso, $match['code']);
                } catch (NumberProviderException $e) {
                    $this->warn("{$service->slug}/{$iso}: {$e->safeErrorCode}");

                    continue;
                }

                foreach ($operators as $row) {
                    $this->line(sprintf('%s / %s / route %d: cost %s%s', $service->slug, $iso, $row['operator'], $row['price'], $dry ? ' (dry run)' : ''));

                    if ($dry) {
                        continue;
                    }

                    [$c, $u, $h] = $this->store($provider, $service, $country, $match, $row, $markup, $floor);
                    $created += $c;
                    $updated += $u;
                    $hidden += $h;
                }
            }
        }

        $this->info("Done. Created {$created} draft offers, updated {$updated}, hid {$hidden} that were no longer profitable.");

        return self::SUCCESS;
    }

    /** @return array{0:int,1:int,2:int} */
    private function store(Provider $provider, NumberService $service, Country $country, array $match, array $row, int $markup, string $floor): array
    {
        return DB::transaction(function () use ($provider, $service, $country, $match, $row, $markup, $floor): array {
            $psId = $this->upsert('number_provider_services', [
                'provider_id' => $provider->getKey(), 'provider_service_code' => $match['code'],
            ], [
                'number_service_id' => $service->getKey(), 'provider_service_name' => $match['name'], 'is_active' => true, 'last_synced_at' => now(),
            ]);

            $pcId = $this->upsert('number_provider_countries', [
                'provider_id' => $provider->getKey(), 'provider_country_code' => strtoupper($country->iso2),
            ], [
                'country_id' => $country->getKey(), 'provider_country_name' => $country->name, 'supports_rental' => false, 'is_active' => true, 'last_synced_at' => now(),
            ]);

            $keys = [
                'provider_id' => $provider->getKey(),
                'number_provider_service_id' => $psId,
                'number_provider_country_id' => $pcId,
                'operator' => (string) $row['operator'],
                'number_type' => 'activation',
            ];

            $stockSynced = $row['count'] !== null ? now() : null;
            $offer = DB::table('number_offers')->where($keys)->first(['id', 'sell_price', 'sell_currency']);
            $created = $updated = $hidden = 0;

            if ($offer === null) {
                $sell = BigDecimal::of($row['price'])->multipliedBy((string) (100 + $markup))->dividedBy('100', 2, RoundingMode::Up);

                if ($sell->isLessThan(BigDecimal::of($floor))) {
                    $sell = BigDecimal::of($floor)->toScale(2, RoundingMode::Up);
                }

                $offerId = DB::table('number_offers')->insertGetId($keys + [
                    'number_service_id' => $service->getKey(),
                    'country_id' => $country->getKey(),
                    'provider_cost' => $row['price'],
                    'provider_currency' => 'USD',
                    'sell_price' => (string) $sell,
                    'sell_currency' => 'USD',
                    'stock_count' => $row['count'],
                    'stock_synced_at' => $stockSynced,
                    'activation_ttl_seconds' => 1200, // documented fixed 20 minutes
                    'allows_retry_sms' => false,
                    'priority' => 0,
                    'review_status' => 'draft',
                    'is_active' => false,
                    'is_visible' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created = 1;
            } else {
                $offerId = (int) $offer->id;
                $values = [
                    'provider_cost' => $row['price'], 'provider_currency' => 'USD',
                    'stock_count' => $row['count'], 'stock_synced_at' => $stockSynced,
                    'activation_ttl_seconds' => 1200, 'updated_at' => now(),
                ];

                if (strtoupper((string) $offer->sell_currency) !== 'USD'
                    || BigDecimal::of((string) $offer->sell_price)->isLessThanOrEqualTo(BigDecimal::of($row['price']))) {
                    $values['is_visible'] = false; // cost caught up with the price: stop selling at a loss
                    $hidden = 1;
                }

                DB::table('number_offers')->where('id', $offerId)->update($values);
                $updated = 1;
            }

            DB::table('number_offer_price_snapshots')->insert([
                'number_offer_id' => $offerId,
                'provider_cost' => $row['price'],
                'provider_currency' => 'USD',
                'stock_count' => $row['count'],
                'captured_at' => now(),
                'raw_hash' => hash('sha256', json_encode($row)),
                'created_at' => now(),
            ]);

            return [$created, $updated, $hidden];
        });
    }

    private function upsert(string $table, array $keys, array $values): int
    {
        $id = DB::table($table)->where($keys)->value('id');

        if ($id !== null) {
            DB::table($table)->where('id', $id)->update($values + ['updated_at' => now()]);

            return (int) $id;
        }

        return (int) DB::table($table)->insertGetId($keys + $values + ['created_at' => now(), 'updated_at' => now()]);
    }
}