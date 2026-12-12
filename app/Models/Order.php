<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    // Money and status fields are guarded. Change them only through an order state service.
    protected $guarded = ['id', 'uuid', 'status', 'payment_state', 'fulfillment_state', 'subtotal', 'discount_amount',
        'fee_total', 'tax_total', 'total', 'seller_gross', 'seller_fee', 'seller_net', 'row_version'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:8', 'discount_amount' => 'decimal:8', 'fee_total' => 'decimal:8',
            'tax_total' => 'decimal:8', 'total' => 'decimal:8',
            'seller_gross' => 'decimal:8', 'seller_fee' => 'decimal:8', 'seller_net' => 'decimal:8',
            'metadata' => 'array',
            'paid_at' => 'datetime', 'seller_accepted_at' => 'datetime', 'seller_deadline_at' => 'datetime',
            'delivered_at' => 'datetime', 'buyer_confirmed_at' => 'datetime', 'completed_at' => 'datetime',
            'canceled_at' => 'datetime', 'refunded_at' => 'datetime',
        ];
    }

    public function scopeForMarketplaceSeller(Builder $query, User $seller): Builder
    {
        return $query
            ->where('seller_id', $seller->getKey())
            ->where('status', '!=', OrderStatus::PendingPayment->value)
            ->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'marketplace')
                ->orWhereNull('metadata->source'))
            ->whereDoesntHave('items.product.category', fn (Builder $category): Builder => $category
                ->where('service_type', ServiceType::Freelance->value));
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function giftDeliveries(): HasManyThrough
    {
        return $this->hasManyThrough(GiftDelivery::class, OrderItem::class);
    }

    public function premiumOrders(): HasManyThrough
    {
        return $this->hasManyThrough(PremiumOrder::class, OrderItem::class);
    }

    public function giftCardOrders(): HasManyThrough
    {
        return $this->hasManyThrough(GiftCardOrder::class, OrderItem::class);
    }

    public function topupOrders(): HasManyThrough
    {
        return $this->hasManyThrough(TopupOrder::class, OrderItem::class);
    }

    public function billOrders(): HasMany
    {
        return $this->hasMany(BillOrder::class);
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(OrderStateTransition::class)->orderBy('created_at');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(OrderDelivery::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function messageReads(): HasMany
    {
        return $this->hasMany(OrderMessageRead::class);
    }

    public function marketplaceConversation(): HasOne
    {
        return $this->hasOne(MarketplaceConversation::class);
    }

    public function p2pOrder(): HasOne
    {
        return $this->hasOne(P2pOrder::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(OrderReview::class);
    }

    public function unreadMessagesFor(User $user): int
    {
        $read = $this->messageReads()->where('user_id', $user->id)->first();
        $query = $this->messages()
            ->where('is_internal', false)
            ->whereNull('deleted_at');

        if (! $read?->last_read_message_id) {
            return $query->count();
        }

        return $query->where('id', '>', $read->last_read_message_id)
            ->where(fn ($messages) => $messages
                ->whereNull('sender_id')
                ->orWhere('sender_id', '!=', $user->id))
            ->count();
    }

    public function markMessagesRead(User $user): void
    {
        $latestMessageId = $this->messages()
            ->where('is_internal', false)
            ->whereNull('deleted_at')
            ->reorder()
            ->latest('id')
            ->value('id');

        $this->messageReads()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'last_read_message_id' => $latestMessageId,
                'last_read_at' => now(),
            ],
        );
    }

    public function hold(): HasOne
    {
        return $this->hasOne(OrderHold::class);
    }

    public function paymentIntents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return HasMany<OrderTaxLine, $this> */
    public function taxLines(): HasMany
    {
        return $this->hasMany(OrderTaxLine::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(OrderDispute::class);
    }

    public function fxQuote(): BelongsTo
    {
        return $this->belongsTo(FxQuote::class);
    }
}
