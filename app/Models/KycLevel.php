<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<int, string>|null $requirements
 */
class KycLevel extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'daily_deposit_limit' => 'decimal:8',
            'daily_withdrawal_limit' => 'decimal:8',
            'monthly_withdrawal_limit' => 'decimal:8',
            'can_deposit' => 'boolean',
            'can_withdraw' => 'boolean',
            'can_invest' => 'boolean',
            'can_trade' => 'boolean',
            'manual_fallback_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<KycVerification, $this> */
    public function verifications(): HasMany
    {
        return $this->hasMany(KycVerification::class);
    }
}
