<?php

namespace App\Models;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Enums\GiftCardType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use InvalidArgumentException;

class GiftCardOffer extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => GiftCardOfferType::class,
            'card_type' => GiftCardType::class,
            'status' => GiftCardOfferStatus::class,
            'rate' => 'decimal:8',
            'total_amount' => 'decimal:18',
            'available_amount' => 'decimal:18',
            'reserved_amount' => 'decimal:18',
            'sold_amount' => 'decimal:18',
            'min_amount' => 'decimal:18',
            'max_amount' => 'decimal:18',
            'payment_window_minutes' => 'integer',
            'requires_verified_counterparty' => 'boolean',
            'views_count' => 'integer',
            'completed_orders_count' => 'integer',
            'moderated_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GiftCardOffer $offer): void {
            if (! $offer->public_id) {
                $offer->public_id = (string) Str::ulid();
            }
        });

        static::saving(function (GiftCardOffer $offer): void {
            if ((float) $offer->rate <= 0
                || (float) $offer->total_amount < 0
                || (float) $offer->available_amount < 0
                || (float) $offer->reserved_amount < 0
                || (float) $offer->sold_amount < 0
                || (float) $offer->reserved_amount + (float) $offer->sold_amount > (float) $offer->total_amount
                || (float) $offer->min_amount < 0
                || ($offer->max_amount !== null && (float) $offer->max_amount < (float) $offer->min_amount)) {
                throw new InvalidArgumentException('Invalid gift-card offer amount or limits.');
            }
        });
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(GiftCardBrand::class, 'gift_card_brand_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(GiftCardOrder::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', GiftCardOfferStatus::Active);
    }

    public function availableAmount(): string
    {
        return (string) max(
            0,
            (float) $this->total_amount - (float) $this->reserved_amount - (float) $this->sold_amount,
        );
    }
}
