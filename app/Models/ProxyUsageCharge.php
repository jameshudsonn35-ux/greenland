<?php

namespace App\Models;

use App\Enums\ProxyChargeStatus;
use App\Enums\ProxyChargeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProxyUsageCharge extends Model
{
    protected $fillable = [
        'proxy_order_id',
        'charge_type',
        'status',
        'quantity',
        'amount',
        'currency',
        'provider_cost',
        'provider_cost_currency',
        'wallet_transaction_id',
        'idempotency_key',
        'reason',
        'posted_at',
        'reversed_at',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'charge_type' => ProxyChargeType::class,
            'status' => ProxyChargeStatus::class,
            'quantity' => 'decimal:3',
            'amount' => 'decimal:6',
            'provider_cost' => 'decimal:6',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProxyOrder::class, 'proxy_order_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}