<?php

namespace App\Services\Boost;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Appends to order_state_transitions using whichever of the expected columns exist. Never breaks an order if it cannot. */
final class OrderTransitions
{
    public static function record(int $orderId, ?string $from, string $to, string $actorType, ?int $actorId, string $reason, array $meta = []): void
    {
        try {
            $columns = Schema::getColumnListing('order_state_transitions');
            $json = json_encode($meta, JSON_THROW_ON_ERROR);

            DB::table('order_state_transitions')->insert(array_intersect_key([
                'order_id' => $orderId, 'from_state' => $from, 'to_state' => $to, 'actor_type' => $actorType, 'actor_id' => $actorId,
                'reason_code' => $reason, 'metadata_json' => $json, 'metadata' => $json, 'created_at' => now(), 'updated_at' => now(),
            ], array_flip($columns)));
        } catch (Throwable $e) {
            report($e);
        }
    }
}