<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProviderServiceMapping extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'provider_cost' => 'decimal:8', 'status_map' => 'array',
            'priority' => 'integer',
            'refill_supported' => 'boolean', 'cancel_supported' => 'boolean',
            'is_active' => 'boolean', 'last_synced_at' => 'datetime',
        ];
    }

    public function isSellable(): bool
    {
        return $this->is_active && $this->policy_status === 'approved' && $this->test_status === 'passed';
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class);
    }

    public function premiumPlan(): BelongsTo
    {
        return $this->belongsTo(PremiumPlan::class);
    }

    public function priceSnapshots(): HasMany
    {
        return $this->hasMany(ProviderPriceSnapshot::class);
    }

    public function giftDeliveries(): HasMany
    {
        return $this->hasMany(GiftDelivery::class);
    }
}
