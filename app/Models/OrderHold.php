<?php

namespace App\Models;

use App\Enums\HoldStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderHold extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => HoldStatus::class, 'amount' => 'decimal:8',
            'held_at' => 'datetime', 'release_eligible_at' => 'datetime',
            'released_at' => 'datetime', 'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentIntent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }

    public function releaseWalletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'release_wallet_transaction_id');
    }

    public function settlementWalletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'settlement_wallet_transaction_id');
    }

    public function refundWalletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'refund_wallet_transaction_id');
    }
}
