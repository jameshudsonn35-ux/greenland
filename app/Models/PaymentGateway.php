<?php

namespace App\Models;

use App\Enums\PaymentGatewayMode;
use App\Enums\PaymentGatewayType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentGateway extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['config'];

    protected function casts(): array
    {
        return [
            'mode' => PaymentGatewayMode::class,
            'type' => PaymentGatewayType::class,
            'supports_deposits' => 'boolean',
            'supports_withdrawals' => 'boolean',
            'supports_refunds' => 'boolean',
            'supports_partial_refunds' => 'boolean',
            'supports_webhooks' => 'boolean',
            'supported_currencies' => 'array',
            'allowed_countries' => 'array',
            'blocked_countries' => 'array',
            'requires_proof' => 'boolean',
            'deposit_needs_approval' => 'boolean',
            'withdrawal_needs_approval' => 'boolean',
            'minimum_amount' => 'decimal:8',
            'maximum_amount' => 'decimal:8',
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    /** @return HasMany<Deposit, $this> */
    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    /** @return HasMany<Withdrawal, $this> */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /** @return HasMany<PaymentIntent, $this> */
    public function paymentIntents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class);
    }

    /** @return HasMany<PaymentAttempt, $this> */
    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return HasMany<PaymentWebhookEvent, $this> */
    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class);
    }
}
