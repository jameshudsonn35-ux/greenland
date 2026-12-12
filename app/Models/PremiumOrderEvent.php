<?php

namespace App\Models;

use App\Enums\PremiumOrderStatus;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PremiumOrderEvent extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['actor_id', 'actor_type', 'meta'];

    protected function casts(): array
    {
        return [
            'old_status' => PremiumOrderStatus::class,
            'new_status' => PremiumOrderStatus::class,
            'is_customer_visible' => 'boolean',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PremiumOrder::class, 'premium_order_id');
    }
}
