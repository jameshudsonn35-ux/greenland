<?php

namespace App\Services\Boost;

use App\Support\Boost\ServiceClassifier;
use App\Support\Marketplace\JsonColumn;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Imports a provider's plain services as DRAFT mappings (inactive, pending review, untested). It never touches an admin's
 * decisions on an existing mapping. Services the provider stops listing are deactivated, with a safety stop if too many vanish.
 * Published Boost services follow cost changes (cost + margin) unless the jump is suspiciously large.
 */
final class BoostCatalogSync
{
    public function __construct(private readonly BoostProviderManager $providers) {}

    /** @return array<string, int> */
    public function run(string $slug, bool $dryRun = false, bool $force = false): array
    {
        $lock = Cache::lock("boost:sync-catalog:{$slug}", 900);

        if (! $lock->get()) {
            throw new RuntimeException('A catalogue sync for this provider is already running.');
        }

        try {
            return $this->sync($slug, $dryRun, $force);
        } finally {
            $lock->release();
        }
    }

    /** @return array<string, int> */
    private function sync(string $slug, bool $dryRun, bool $force): array
    {
        $provider = $this->providers->provider($slug);
        $providerId = (int) DB::table('providers')->where('slug', $slug)->value('id');
        $currency = strtoupper((string) (config("boost.providers.{$slug}.currency") ?: $provider->balance()->currency));

        if (! DB::table('currencies')->where('code', $currency)->exists()) {
            throw new RuntimeException("Currency {$currency} is not in your currencies table.");
        }

        $all = $provider->services();
        $plain = array_values(array_filter($all, fn ($s) => $s->isPlain()));

        if ($plain === []) {
            throw new RuntimeException('The provider returned no usable services. Nothing was changed.');
        }

        $capability = (string) config('boost.capability', 'social_engagement');
        $columns = Schema::getColumnListing('provider_service_mappings');
        $platforms = DB::table('social_media_platforms')->pluck('code')->all();
        $existing = DB::table('provider_service_mappings')->where('provider_id', $providerId)->where('capability', $capability)
            ->where('country_code', '*')->get()->keyBy('provider_product_code');
        $seen = array_fill_keys(array_map(fn ($s) => $s->id, $plain), true);
        $active = $existing->filter(fn ($r) => (bool) $r->is_active);
        $vanishing = $active->filter(fn ($r) => ! isset($seen[$r->provider_product_code]));

        if (! $force && $active->count() >= 10 && $vanishing->count() > $active->count() * 0.5) {
            throw new RuntimeException("The provider no longer lists {$vanishing->count()} of {$active->count()} active services. Check it, then re-run with --force.");
        }

        $stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'deactivated' => 0, 'skipped' => count($all) - count($plain), 'repriced' => 0, 'price_blocked' => 0, 'snapshots' => 0];

        $work = function () use ($plain, $existing, $vanishing, $columns, $platforms, $capability, $providerId, $currency, $dryRun, &$stats): void {
            $touched = [];

            foreach ($plain as $svc) {
                $row = $existing->get($svc->id);
                $fields = [
                    'provider_service_name' => mb_substr($svc->name, 0, 255),
                    'min_quantity' => $svc->min,
                    'max_quantity' => $svc->max,
                    'provider_cost' => $svc->rate,
                    'cost_per_units' => 1000,
                    'currency_code' => $currency,
                    'refill_supported' => $svc->refill,
                    'cancel_supported' => $svc->cancel,
                    'last_synced_at' => now(),
                    'updated_at' => now(),
                ];

                if ($row === null) {
                    $stats['created']++;

                    if (! $dryRun) {
                        $id = (int) DB::table('provider_service_mappings')->insertGetId(array_intersect_key($fields + [
                            'provider_id' => $providerId,
                            'product_id' => null,
                            'boost_service_id' => null,
                            'gift_id' => null,
                            'provider_product_code' => $svc->id,
                            'capability' => $capability,
                            'country_code' => '*',
                            'platform' => ServiceClassifier::platform($svc->category, $svc->name, $platforms),
                            'service_type' => ServiceClassifier::type($svc->name, $svc->category),
                            'policy_status' => 'pending_review',
                            'test_status' => 'untested',
                            'is_active' => false,
                            'priority' => 100,
                            'media_type' => 'none',
                            'created_at' => now(),
                        ], array_flip($columns)));
                        $stats['snapshots'] += PriceSnapshots::capture($id, $svc->rate, $currency, $svc->fingerprint()) ? 1 : 0;
                    }

                    continue;
                }

                $costChanged = MoneyMath::decimal($row->provider_cost)->compareTo(MoneyMath::decimal($svc->rate)) !== 0 || strtoupper((string) $row->currency_code) !== $currency;
                $changed = $costChanged || $row->provider_service_name !== $fields['provider_service_name']
                    || (int) $row->min_quantity !== $svc->min || (int) $row->max_quantity !== $svc->max
                    || (bool) $row->refill_supported !== $svc->refill || (bool) $row->cancel_supported !== $svc->cancel;

                if (! $changed) {
                    $stats['unchanged']++;

                    if (! $dryRun) {
                        DB::table('provider_service_mappings')->where('id', $row->id)->update(['last_synced_at' => now()]);
                    }

                    continue;
                }

                $stats['updated']++;

                if (! $dryRun) {
                    DB::table('provider_service_mappings')->where('id', $row->id)->update(array_intersect_key($fields, array_flip($columns)));

                    if ($costChanged) {
                        $stats['snapshots'] += PriceSnapshots::capture((int) $row->id, $svc->rate, $currency, $svc->fingerprint()) ? 1 : 0;
                    }

                    if ($row->boost_service_id !== null) {
                        $touched[(int) $row->boost_service_id] = ($touched[(int) $row->boost_service_id] ?? false) || $costChanged;
                    }
                }
            }

            foreach ($vanishing as $row) {
                $stats['deactivated']++;

                if (! $dryRun) {
                    DB::table('provider_service_mappings')->where('id', $row->id)->update(['is_active' => false, 'updated_at' => now()]);

                    if ($row->boost_service_id !== null) {
                        $touched[(int) $row->boost_service_id] = $touched[(int) $row->boost_service_id] ?? false;
                    }
                }
            }

            foreach ($touched as $serviceId => $costChanged) {
                $this->refreshBoostService($serviceId, $costChanged, $capability, $stats);
            }
        };

        $dryRun ? $work() : DB::transaction($work);

        return $stats;
    }

    /** Keeps service flags and price in step with the primary sellable provider mapping. */
    private function refreshBoostService(int $serviceId, bool $reprice, string $capability, array &$stats): void
    {
        $primary = DB::table('provider_service_mappings')->where('boost_service_id', $serviceId)->where('capability', $capability)
            ->where('is_active', true)->where('policy_status', 'approved')->where('test_status', 'passed')
            ->orderBy('priority')->orderBy('id')->first();

        if ($primary === null) {
            return;
        }

        DB::table('boost_services')->where('id', $serviceId)->update([
            'refill_supported' => (bool) $primary->refill_supported,
            'cancel_supported' => (bool) $primary->cancel_supported,
            'updated_at' => now(),
        ]);

        if (! $reprice || ! setting_bool('boost.auto_reprice', true)) {
            return;
        }

        $service = DB::table('boost_services')->where('id', $serviceId)->first(['unit_price', 'currency_code', 'meta']);

        if ($service === null || strtoupper((string) $service->currency_code) !== strtoupper((string) $primary->currency_code)) {
            return;
        }

        $margin = JsonColumn::decode($service->meta ?? null)['margin_percent'] ?? setting('boost.margin_percent', 25);
        $new = BoostPricing::unitPrice(MoneyMath::normalize($primary->provider_cost), (int) $primary->cost_per_units, (string) $margin);
        $old = MoneyMath::decimal(MoneyMath::normalize($service->unit_price));
        $jump = MoneyMath::decimal((string) config('boost.limits.max_price_jump_percent', 100));

        if (! $old->isZero() && MoneyMath::decimal($new)->isGreaterThan($old->multipliedBy(MoneyMath::decimal('100')->plus($jump))->dividedByExact(100))) {
            $stats['price_blocked']++;
            Log::warning('boost: price jump blocked, review manually', ['boost_service_id' => $serviceId, 'old' => (string) $old, 'new' => $new]);

            return;
        }

        DB::table('boost_services')->where('id', $serviceId)->update(['unit_price' => $new, 'updated_at' => now()]);
        $stats['repriced']++;
    }
}
