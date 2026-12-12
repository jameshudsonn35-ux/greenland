<?php

namespace App\Models;

use App\Enums\SocialMediaServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoostService extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'service_type' => SocialMediaServiceType::class,
            'unit_price' => 'decimal:8',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'refill_supported' => 'boolean',
            'cancel_supported' => 'boolean',
            'guarantee_days' => 'integer',
            'meta' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(SocialMediaPlatform::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ProviderServiceMapping::class);
    }
}
