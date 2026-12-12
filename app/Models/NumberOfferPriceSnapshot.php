<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class NumberOfferPriceSnapshot extends Model
{
    use ImmutableRecord;
    
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'provider_cost' => 'decimal:6',
            'stock_count' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Number offer price snapshots are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Number offer price snapshots are append-only and cannot be deleted.');
        });
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(NumberOffer::class, 'number_offer_id');
    }
}
