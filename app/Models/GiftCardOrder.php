<?php

namespace App\Models;

use App\Enums\GiftCardOrderStatus;
use App\Enums\GiftCardType;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class GiftCardOrder extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'card_type' => GiftCardType::class,
            'card_amount' => 'decimal:18',
            'rate' => 'decimal:8',
            'fee_amount' => 'decimal:8',
            'payment_expires_at' => 'datetime',
            'funded_at' => 'datetime',
            'delivered_at' => 'datetime',
            'auto_release_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function order(): HasOneThrough
    {
        return $this->hasOneThrough(
            Order::class,
            OrderItem::class,
            'id',
            'id',
            'order_item_id',
            'order_id',
        );
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(GiftCardOffer::class, 'gift_card_offer_id');
    }

    public function scopeAwaitingRelease(Builder $query): Builder
    {
        return $query->whereNotNull('delivered_at')
            ->whereNull('completed_at')
            ->whereNotNull('auto_release_at');
    }

    public function effectiveStatus(): GiftCardOrderStatus
    {
        $order = $this->orderItem?->order;

        return match ($order?->status) {
            OrderStatus::PendingPayment => GiftCardOrderStatus::AwaitingFunding,
            OrderStatus::Paid, OrderStatus::SellerAccepted, OrderStatus::InProgress => $this->funded_at
                ? GiftCardOrderStatus::Funded
                : GiftCardOrderStatus::AwaitingFunding,
            OrderStatus::Delivered => GiftCardOrderStatus::Delivered,
            OrderStatus::AwaitingBuyerConfirmation => $this->confirmed_at
                ? GiftCardOrderStatus::Confirmed
                : GiftCardOrderStatus::Delivered,
            OrderStatus::Disputed, OrderStatus::Overdue => GiftCardOrderStatus::Disputed,
            OrderStatus::Completed => GiftCardOrderStatus::Completed,
            OrderStatus::Refunded, OrderStatus::PartiallyRefunded, OrderStatus::RefundPending => GiftCardOrderStatus::Refunded,
            OrderStatus::Canceled, OrderStatus::CancellationRequested => GiftCardOrderStatus::Cancelled,
            default => $this->payment_expires_at && $this->payment_expires_at->isPast()
                ? GiftCardOrderStatus::Expired
                : GiftCardOrderStatus::AwaitingFunding,
        };
    }
}
