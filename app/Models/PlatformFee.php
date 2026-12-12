<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformFee extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['gross_basis' => 'decimal:8', 'fee_amount' => 'decimal:8', 'tax_amount' => 'decimal:8', 'rule_snapshot' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}