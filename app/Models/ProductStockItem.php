<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStockItem extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['content_ciphertext'];

    protected function casts(): array
    {
        return ['content_ciphertext' => 'encrypted', 'reserved_until' => 'datetime', 'sold_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}