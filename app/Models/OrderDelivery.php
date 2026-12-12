<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDelivery extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['content_ciphertext'];

    protected function casts(): array
    {
        return [
            'content_ciphertext' => 'encrypted',
            'evidence' => 'array',
            'metadata' => 'array',
            'delivered_at' => 'datetime',
            'first_revealed_at' => 'datetime',
            'verified_at' => 'datetime',
            'retention_until' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
