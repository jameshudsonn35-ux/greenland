<?php

namespace App\Models;

use App\Enums\GiftDeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GiftDelivery extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['address_ciphertext', 'internal_note'];

    protected function casts(): array
    {
        return [
            'address_ciphertext' => 'encrypted:array',
            'status' => GiftDeliveryStatus::class,
            'delivery_fee_amount' => 'decimal:8',
            'address_confirmed_at' => 'datetime',
            'address_retention_until' => 'datetime',
            'address_redacted_at' => 'datetime',
            'estimated_delivery_at' => 'datetime',
            'shipped_at' => 'datetime',
            'out_for_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'delivery_failed_at' => 'datetime',
            'returned_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ProviderServiceMapping::class, 'provider_service_mapping_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(GiftDeliveryEvent::class)->orderBy('occurred_at')->orderBy('id');
    }
}
