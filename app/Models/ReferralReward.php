<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralReward extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8', 'approved_at' => 'datetime',
            'paid_at' => 'datetime', 'reversed_at' => 'datetime',
        ];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(ReferralQualification::class, 'referral_qualification_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}