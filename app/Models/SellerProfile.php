<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SellerProfile extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $guarded = ['id', 'status', 'is_verified', 'verified_at']; // verification is set by services only

    protected function casts(): array
    {
        return [
            'social_links' => 'array', 'is_verified' => 'boolean', 'avg_rating' => 'decimal:2',
            'verified_at' => 'datetime', 'last_seen_at' => 'datetime',
            'is_away' => 'boolean', 'away_until' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id', 'user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(OrderReview::class, 'seller_id', 'user_id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seller_follows')
            ->withTimestamps();
    }

    public function sellerFollows(): HasMany
    {
        return $this->hasMany(SellerFollow::class);
    }
}
