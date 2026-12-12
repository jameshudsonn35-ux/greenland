<?php

namespace App\Models;

use App\Enums\NumberChargeStatus;
use App\Enums\NumberChargeType;
use App\Models\Concerns\BelongsToActivationOrRental;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class NumberUsageCharge extends Model
{
    use BelongsToActivationOrRental;

    protected $fillable = [
        'number_activation_id',
        'number_rental_id',
        'charge_type',
        'status',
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
            'charge_type' => NumberChargeType::class,
            'status' => NumberChargeStatus::class,
            'amount' => 'decimal:6',
            'provider_cost' => 'decimal:6',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $charge): void {
            if ($charge->status === NumberChargeStatus::Posted && $charge->wallet_transaction_id === null) {
                throw new LogicException('A posted number charge must reference its wallet transaction.');
            }
        });
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
