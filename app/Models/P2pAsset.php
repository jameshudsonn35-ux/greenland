<?php

namespace App\Models;

use App\Enums\P2pAssetRisk;
use App\Enums\P2pAssetType;
use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class P2pAsset extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => P2pAssetType::class,
            'risk' => P2pAssetRisk::class,
            'decimals' => 'integer',
            'min_qty' => 'decimal:18',
            'max_qty' => 'decimal:18',
            'reference_usd' => 'decimal:8',
            'reference_updated_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function assetNetworks(): HasMany
    {
        return $this->hasMany(P2pAssetNetwork::class)->orderBy('id');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(P2pAd::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
