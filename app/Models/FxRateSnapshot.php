<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FxRateSnapshot extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:12',
            'is_stale' => 'boolean',
            'provider_observed_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }
    public function scopePair(Builder $q, string $base, string $quote): Builder
    {
        return $q->where('base_currency', $base)->where('quote_currency', $quote);
    }

    /** Most recent snapshot for base -> quote (rate = quote units per 1 base unit). */
    public static function currentRate(string $base, string $quote): ?self
    {
        return static::query()->pair($base, $quote)
            ->orderByDesc('provider_observed_at')->orderByDesc('fetched_at')->first();
    }

    /** @return BelongsTo<FxProvider, $this> */
    public function fxProvider(): BelongsTo
    {
        return $this->belongsTo(FxProvider::class);
    }

    /** @return BelongsTo<Currency, $this> */
    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency', 'code');
    }

    /** @return BelongsTo<Currency, $this> */
    public function quoteCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'quote_currency', 'code');
    }
}
