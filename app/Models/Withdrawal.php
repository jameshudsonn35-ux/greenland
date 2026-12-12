<?php

namespace App\Models;

use App\Enums\WithdrawalRiskState;
use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Withdrawal extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:8', 'fee_amount' => 'decimal:8', 'net_amount' => 'decimal:8',
            'destination_snapshot' => 'array',
            'approved_at' => 'datetime', 'submitted_at' => 'datetime', 'paid_at' => 'datetime',
            'status' => WithdrawalStatus::class,
            'risk_state' => WithdrawalRiskState::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PayoutAccount, $this> */
    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /** @return BelongsTo<Admin, $this> */
    public function secondApprover(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'second_approved_by');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<PaymentGateway, $this> */
    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    /** @return BelongsTo<FxQuote, $this> */
    public function fxQuote(): BelongsTo
    {
        return $this->belongsTo(FxQuote::class);
    }

    /** @return HasMany<PayoutAttempt, $this> */
    public function payoutAttempts(): HasMany
    {
        return $this->hasMany(PayoutAttempt::class)->orderBy('attempt_no');
    }
}
