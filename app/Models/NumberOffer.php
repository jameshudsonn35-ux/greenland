<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NumberOfferReviewStatus;
use App\Enums\NumberType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class NumberOffer extends Model
{
    protected $attributes = [
        'number_type' => 'activation',
        'review_status' => 'draft',
        'is_active' => false,
        'is_visible' => false,
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'number_type' => NumberType::class,
            'review_status' => NumberOfferReviewStatus::class,
            'provider_cost' => 'decimal:6',
            'sell_price' => 'decimal:6',
            'provider_max_price' => 'decimal:6',
            'success_rate' => 'decimal:2',
            'stock_count' => 'integer',
            'activation_ttl_seconds' => 'integer',
            'rental_min_hours' => 'integer',
            'rental_max_hours' => 'integer',
            'priority' => 'integer',
            'allows_retry_sms' => 'boolean',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'stock_synced_at' => 'datetime',
            'last_tested_at' => 'datetime',
        ];
    }

    public function scopeSellable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('is_visible', true)
            ->where('review_status', NumberOfferReviewStatus::Approved->value)
            ->where(function (Builder $query): void {
                $query->whereNull('stock_count')->orWhere('stock_count', '>', 0);
            });
    }

    public function isSellable(): bool
    {
        return $this->is_active
            && $this->is_visible
            && $this->review_status?->isSellable()
            && ($this->stock_count === null || $this->stock_count > 0);
    }

    public function numberService(): BelongsTo
    {
        return $this->belongsTo(NumberService::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function providerService(): BelongsTo
    {
        return $this->belongsTo(NumberProviderService::class, 'number_provider_service_id');
    }

    public function providerCountry(): BelongsTo
    {
        return $this->belongsTo(NumberProviderCountry::class, 'number_provider_country_id');
    }

    public function priceSnapshots(): HasMany
    {
        return $this->hasMany(NumberOfferPriceSnapshot::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(NumberActivation::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(NumberRental::class);
    }

    protected static function booted(): void
    {
        static::updating(function (self $offer): void {
            if ($offer->isDirty('review_status')) {
                $current = NumberOfferReviewStatus::from($offer->getRawOriginal('review_status'));
                $next = $offer->review_status;

                if (! $current->canTransitionTo($next)) {
                    throw new LogicException('The number offer review status transition is not allowed.');
                }
            }
        });
    }
}
