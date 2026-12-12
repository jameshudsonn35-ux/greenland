<?php

namespace App\Models;

use App\Enums\ServiceType;
use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasDisplayMedia, SoftDeletes;

    // Status/review fields are changed only by services and moderators, never mass-assigned from requests.
    protected $guarded = ['id', 'uuid', 'status', 'reviewed_by', 'reviewed_at', 'rating_avg', 'reviews_count', 'sales_count', 'views_count'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:8', 'compare_at_price' => 'decimal:8',
            'attributes' => 'array', 'is_featured' => 'boolean',
            'rating_avg' => 'decimal:2',
            'published_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    public function scopePurchasable(Builder $q): Builder
    {
        return $q->where('status', 'active')
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeFreelance(Builder $query): Builder
    {
        return $query->whereHas('category', fn (Builder $category) => $category
            ->where('service_type', ServiceType::Freelance->value));
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'product_favorites')->withTimestamps();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function freelanceExtras(): HasMany
    {
        return $this->hasMany(FreelanceServiceExtra::class)->orderBy('sort_order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(ProductStockItem::class);
    }

    public function marketplaceConversations(): HasMany
    {
        return $this->hasMany(MarketplaceConversation::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ProviderServiceMapping::class);
    }

    public function socialMediaService(): HasOne
    {
        return $this->hasOne(SocialMediaService::class);
    }
}
