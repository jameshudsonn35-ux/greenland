<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $guarded = ['id', 'products_count'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 'is_featured' => 'boolean', 'requires_seller_kyc' => 'boolean',
            'requires_provider' => 'boolean', 'is_admin_fulfilled' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function categoryAttributes(): HasMany
    {
        return $this->hasMany(CategoryAttribute::class)->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function websiteServicePackages(): HasMany
    {
        return $this->hasMany(WebsiteServicePackage::class);
    }
}
