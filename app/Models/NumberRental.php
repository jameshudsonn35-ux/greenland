<?php

namespace App\Models;

use App\Enums\NumberRefundState;
use App\Enums\NumberRentalStatus;
use App\Models\Concerns\HasEncryptedPhoneNumber;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NumberRental extends Model
{
    use HasEncryptedPhoneNumber;
    use HasReference;

    protected $fillable = [
        'order_id',
        'order_item_id',
        'user_id',
        'number_offer_id',
        'provider_id',
        'provider_order_attempt_id',
        'country_id',
        'number_service_id',
        'idempotency_key',
        'quoted_price',
        'quote_currency',
        'provider_cost',
        'provider_cost_currency',
        'fx_quote_id',
        'rental_hours',
        'auto_renew',
    ];

    protected $hidden = ['phone_number', 'phone_number_hash'];

    protected $attributes = [
        'status' => 'pending',
        'refund_state' => 'not_applicable',
    ];

    protected static function referencePrefix(): string
    {
        return 'RNT';
    }

    protected function casts(): array
    {
        return [
            'status' => NumberRentalStatus::class,
            'refund_state' => NumberRefundState::class,
            'phone_number' => 'encrypted',
            'quoted_price' => 'decimal:6',
            'provider_cost' => 'decimal:6',
            'rental_hours' => 'integer',
            'auto_renew' => 'boolean',
            'renewal_count' => 'integer',
            'sms_received_count' => 'integer',
            'poll_attempts' => 'integer',
            'risk_flag' => 'boolean',
            'last_polled_at' => 'datetime',
            'next_poll_at' => 'datetime',
            'requested_at' => 'datetime',
            'allocated_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'first_message_at' => 'datetime',
            'last_message_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeDueForPolling(Builder $query): Builder
    {
        return $query
            ->where('status', NumberRentalStatus::Active->value)
            ->where(function (Builder $query): void {
                $query->whereNull('next_poll_at')->orWhere('next_poll_at', '<=', now());
            });
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->where('status', NumberRentalStatus::Active->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(NumberOffer::class, 'number_offer_id');
    }

    public function providerOrderAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function numberService(): BelongsTo
    {
        return $this->belongsTo(NumberService::class);
    }

    public function fxQuote(): BelongsTo
    {
        return $this->belongsTo(FxQuote::class);
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(NumberMessage::class, 'number_rental_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(NumberActivationEvent::class, 'number_rental_id');
    }

    public function usageCharges(): HasMany
    {
        return $this->hasMany(NumberUsageCharge::class, 'number_rental_id');
    }

    public function abuseReports(): HasMany
    {
        return $this->hasMany(NumberAbuseReport::class, 'number_rental_id');
    }
}
