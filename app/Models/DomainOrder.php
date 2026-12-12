<?php

namespace App\Models;

use App\Enums\DomainOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainOrder extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => DomainOrderStatus::class,
            'registration_period_years' => 'integer',
            'name_servers' => 'array',
            'auto_renew' => 'boolean',
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'transfer_started_at' => 'datetime',
            'last_provider_sync_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
