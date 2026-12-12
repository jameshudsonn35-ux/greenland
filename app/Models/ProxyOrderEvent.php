<?php

namespace App\Models;

use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyOrderStatus;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only audit trail for proxy orders. Corrections are new rows. Never put credentials in metadata. */
class ProxyOrderEvent extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'proxy_order_id',
        'event_type',
        'from_status',
        'to_status',
        'source',
        'actor_type',
        'actor_id',
        'provider_raw_status',
        'reason_code',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => ProxyEventType::class,
            'from_status' => ProxyOrderStatus::class,
            'to_status' => ProxyOrderStatus::class,
            'source' => ProxyEventSource::class,
            'metadata' => 'array',
        ];
    }

    /**
     * @param  array{from_status?: ?ProxyOrderStatus, to_status?: ?ProxyOrderStatus, source?: ProxyEventSource, actor_type?: ?string, actor_id?: ?int, provider_raw_status?: ?string, reason_code?: ?string, metadata?: ?array}  $attributes
     */
    public static function record(ProxyOrder $order, ProxyEventType $type, array $attributes = []): static
    {
        return static::create(array_merge(
            ['source' => ProxyEventSource::System],
            $attributes,
            ['proxy_order_id' => $order->getKey(), 'event_type' => $type],
        ));
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProxyOrder::class, 'proxy_order_id');
    }
}