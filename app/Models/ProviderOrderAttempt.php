<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProviderOrderAttempt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime', 'last_polled_at' => 'datetime', 'completed_at' => 'datetime',
        ];
    }

    /** True when the outcome is unknown, so never auto-failover to another provider. */
    public function isAmbiguous(): bool
    {
        return in_array($this->state, ['unknown', 'needs_review'], true);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ProviderServiceMapping::class, 'provider_service_mapping_id');
    }

    public function numberActivations(): HasMany
    {
        return $this->hasMany(NumberActivation::class);
    }

    public function numberRentals(): HasMany
    {
        return $this->hasMany(NumberRental::class);
    }

    public function premiumOrder(): HasOne
    {
        return $this->hasOne(PremiumOrder::class);
    }

    public function billOrder(): HasOne
    {
        return $this->hasOne(BillOrder::class);
    }

    public function proxyOrders(): HasMany
    {
        return $this->hasMany(ProxyOrder::class);
    }
}
