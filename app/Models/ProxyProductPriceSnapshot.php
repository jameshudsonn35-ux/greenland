<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only price and stock history. Retention pruning must use a deliberate query-builder delete. */
class ProxyProductPriceSnapshot extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'proxy_product_id',
        'provider_cost',
        'provider_currency',
        'stock_count',
        'captured_at',
        'raw_hash',
    ];

    protected function casts(): array
    {
        return [
            'provider_cost' => 'decimal:6',
            'stock_count' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProxyProduct::class, 'proxy_product_id');
    }
}