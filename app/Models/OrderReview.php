<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReview extends Model
{
    protected $guarded = ['id', 'is_verified_purchase', 'is_visible'];

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'is_verified_purchase' => 'boolean',
            'is_visible' => 'boolean',
            'replied_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function scopeEligibleForMarketplaceDisplay(Builder $query): Builder
    {
        return $query->whereHas('order', static function (Builder $order): void {
            $order->where('status', OrderStatus::Completed->value)
                ->orWhere(static function (Builder $canceled): void {
                    $canceled->where('status', OrderStatus::Refunded->value)
                        ->where('cancel_reason', 'buyer_canceled_before_fulfillment');
                });
        });
    }
}
