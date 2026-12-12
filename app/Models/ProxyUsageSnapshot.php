<?php

namespace App\Models;

use App\Enums\ProxyEventSource;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only usage history. Old rows are pruned with a deliberate query-builder delete. */
class ProxyUsageSnapshot extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'proxy_order_id',
        'traffic_used_bytes',
        'requests_total',
        'source',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'traffic_used_bytes' => 'integer',
            'requests_total' => 'integer',
            'source' => ProxyEventSource::class,
            'captured_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProxyOrder::class, 'proxy_order_id');
    }
}