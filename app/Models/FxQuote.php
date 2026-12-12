<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $expires_at
 */
class FxQuote extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:8', 'quote_amount' => 'decimal:8', 'rate' => 'decimal:12',
            'markup_percent' => 'decimal:6', 'fee_amount' => 'decimal:8',
            'rate_observed_at' => 'datetime', 'expires_at' => 'datetime', 'consumed_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && $this->expires_at->isFuture();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    /** @return MorphTo<Model, $this> */
    public function quotable(): MorphTo
    {
        return $this->morphTo();
    }
}
