<?php

namespace App\Services\Boost;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Records a provider price change. Skips quietly (returns false) if the table does not look as expected. */
final class PriceSnapshots
{
    public static function capture(int $mappingId, string $cost, string $currency, string $hash): bool
    {
        try {
            $columns = Schema::getColumnListing('provider_price_snapshots');
            $key = in_array('provider_service_mapping_id', $columns, true) ? 'provider_service_mapping_id' : (in_array('mapping_id', $columns, true) ? 'mapping_id' : null);

            if ($key === null) {
                return false;
            }

            DB::table('provider_price_snapshots')->insert(array_intersect_key([
                $key => $mappingId, 'provider_cost' => $cost, 'currency_code' => $currency, 'currency' => $currency, 'cost_per_units' => 1000,
                'captured_at' => now(), 'raw_service_hash' => $hash, 'created_at' => now(), 'updated_at' => now(),
            ], array_flip($columns)));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}