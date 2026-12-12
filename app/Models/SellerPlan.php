<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $version
 */
class SellerPlan extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 'is_public' => 'boolean', 'is_popular' => 'boolean',
            'commission_rate' => 'decimal:4',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(SellerPlanFeature::class)->orderBy('sort_order');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(SellerPlanPrice::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerPlanSubscription::class);
    }
}