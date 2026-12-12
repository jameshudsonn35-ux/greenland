<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurrencySetting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'enabled_for_display' => 'boolean', 'enabled_for_deposit' => 'boolean',
            'enabled_for_withdrawal' => 'boolean', 'enabled_for_checkout' => 'boolean',
            'enabled_for_seller_earnings' => 'boolean', 'enabled_for_refunds' => 'boolean',
            'in_maintenance' => 'boolean',
            'minimum_deposit' => 'decimal:8', 'maximum_deposit' => 'decimal:8',
            'minimum_withdrawal' => 'decimal:8', 'maximum_withdrawal' => 'decimal:8',
            'deposit_fee_rule' => 'array', 'withdrawal_fee_rule' => 'array',
        ];
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }
}