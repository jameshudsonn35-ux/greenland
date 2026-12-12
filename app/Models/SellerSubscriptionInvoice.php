<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerSubscriptionInvoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8', 'tax_amount' => 'decimal:8',
            'period_start' => 'datetime', 'period_end' => 'datetime',
            'due_at' => 'datetime', 'paid_at' => 'datetime', 'next_attempt_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SellerPlanSubscription::class, 'seller_plan_subscription_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}