<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FxProvider extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'supports_history' => 'boolean',
            'supports_pairs' => 'boolean',
            'commercial_approved_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
        ];
    }

    /** @return HasMany<FxProviderCredential, $this> */
    public function credentials(): HasMany
    {
        return $this->hasMany(FxProviderCredential::class);
    }

    /** @return HasMany<FxRateSnapshot, $this> */
    public function rateSnapshots(): HasMany
    {
        return $this->hasMany(FxRateSnapshot::class);
    }

    /** @return HasMany<FxQuote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(FxQuote::class);
    }

    public function isUsable(): bool
    {
        return $this->is_active
            && in_array($this->health_status, ['healthy', 'degraded', 'unknown'], true);
    }
}
