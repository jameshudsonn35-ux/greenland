<?php

namespace App\Models;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberRefundState;
use App\Models\Concerns\HasEncryptedPhoneNumber;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NumberActivation extends Model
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
    ];

    protected $hidden = ['phone_number', 'phone_number_hash'];

    protected $attributes = [
        'status' => 'pending',
        'refund_state' => 'not_applicable',
        'can_get_another_sms' => false,
        'sms_received_count' => 0,
        'poll_attempts' => 0,
        'risk_flag' => false,
    ];

    protected static function referencePrefix(): string
    {
        return 'NUM';
    }

    protected function casts(): array
    {
        return [
            'phone_number' => 'encrypted',
            'status' => NumberActivationStatus::class,
            'refund_state' => NumberRefundState::class,
            'quoted_price' => 'decimal:6',
            'provider_cost' => 'decimal:6',
            'can_get_another_sms' => 'boolean',
            'sms_received_count' => 'integer',
            'poll_attempts' => 'integer',
            'risk_flag' => 'boolean',
            'last_polled_at' => 'datetime',
            'next_poll_at' => 'datetime',
            'requested_at' => 'datetime',
            'allocated_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancel_allowed_at' => 'datetime',
            'first_message_at' => 'datetime',
            'last_message_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public static function pollableStatusValues(): array
    {
        return array_values(array_map(
            fn (NumberActivationStatus $status): string => $status->value,
            array_filter(
                NumberActivationStatus::cases(),
                fn (NumberActivationStatus $status): bool => $status->shouldPoll()
            )
        ));
    }

    public function scopeDueForPolling(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::pollableStatusValues())
            ->where(function (Builder $query): void {
                $query->whereNull('next_poll_at')->orWhere('next_poll_at', '<=', now());
            });
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::pollableStatusValues())
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isCancellable(): bool
    {
        return $this->status === NumberActivationStatus::WaitingForSms
            && $this->sms_received_count === 0
            && ($this->cancel_allowed_at === null || $this->cancel_allowed_at->isPast());
    }

    public function canRequestAnotherSms(): bool
    {
        return $this->status === NumberActivationStatus::SmsReceived && $this->can_get_another_sms;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(NumberOffer::class, 'number_offer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function providerOrderAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class);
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
        return $this->hasMany(NumberMessage::class, 'number_activation_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(NumberActivationEvent::class, 'number_activation_id');
    }

    public function usageCharges(): HasMany
    {
        return $this->hasMany(NumberUsageCharge::class, 'number_activation_id');
    }

    public function abuseReports(): HasMany
    {
        return $this->hasMany(NumberAbuseReport::class, 'number_activation_id');
    }
}
