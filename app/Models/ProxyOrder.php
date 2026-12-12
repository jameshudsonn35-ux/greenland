<?php

namespace App\Models;

use App\Enums\ProxyDeliveryState;
use App\Enums\ProxyOrderStatus;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyRefundState;
use App\Enums\ProxyRotationMode;
use App\Enums\ProxyType;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProxyOrder extends Model
{
    use HasReference;

    /** Creation-time fields only. Status and provider-driven fields change through a transition service. */
    protected $fillable = [
        'order_id',
        'order_item_id',
        'user_id',
        'proxy_product_id',
        'provider_id',
        'provider_account_id',
        'provider_order_attempt_id',
        'provider_api',
        'provider_sku',
        'idempotency_key',
        'proxy_type',
        'pricing_model',
        'rotation_mode',
        'country_id',
        'region',
        'city',
        'sticky_session_minutes',
        'quantity',
        'traffic_quota_bytes',
        'ip_count',
        'term_days',
        'quoted_price',
        'quote_currency',
        'provider_cost',
        'provider_cost_currency',
        'fx_quote_id',
        'auto_renew',
    ];

    protected $attributes = [
        'status' => 'pending',
        'delivery_state' => 'not_delivered',
        'refund_state' => 'not_applicable',
        'traffic_used_bytes' => 0,
    ];

    protected static function referencePrefix(): string
    {
        return 'PRX';
    }

    protected function casts(): array
    {
        return [
            'status' => ProxyOrderStatus::class,
            'delivery_state' => ProxyDeliveryState::class,
            'refund_state' => ProxyRefundState::class,
            'proxy_type' => ProxyType::class,
            'pricing_model' => ProxyPricingModel::class,
            'rotation_mode' => ProxyRotationMode::class,
            'quantity' => 'decimal:3',
            'traffic_quota_bytes' => 'integer',
            'traffic_used_bytes' => 'integer',
            'ip_count' => 'integer',
            'term_days' => 'integer',
            'sticky_session_minutes' => 'integer',
            'quoted_price' => 'decimal:6',
            'provider_cost' => 'decimal:6',
            'auto_renew' => 'boolean',
            'risk_flag' => 'boolean',
            'usage_sync_attempts' => 'integer',
            'requested_at' => 'datetime',
            'provisioned_at' => 'datetime',
            'credentials_delivered_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'terminated_at' => 'datetime',
            'last_usage_sync_at' => 'datetime',
            'next_usage_sync_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public static function usageSyncStatusValues(): array
    {
        return array_values(array_map(
            fn (ProxyOrderStatus $status) => $status->value,
            array_filter(ProxyOrderStatus::cases(), fn (ProxyOrderStatus $status) => $status->shouldSyncUsage())
        ));
    }

    public function scopeDueForUsageSync(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::usageSyncStatusValues())
            ->where(function (Builder $q) {
                $q->whereNull('next_usage_sync_at')->orWhere('next_usage_sync_at', '<=', now());
            });
    }

    /** Orders still running past their expiry date. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [
                ProxyOrderStatus::Active->value,
                ProxyOrderStatus::Suspended->value,
                ProxyOrderStatus::QuotaExhausted->value,
            ])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Remaining traffic in bytes, or null when the order has no traffic quota. */
    public function remainingBytes(): ?int
    {
        if ($this->traffic_quota_bytes === null) {
            return null;
        }

        return max(0, $this->traffic_quota_bytes - $this->traffic_used_bytes);
    }

    public function isQuotaExhausted(): bool
    {
        return $this->traffic_quota_bytes !== null && $this->traffic_used_bytes >= $this->traffic_quota_bytes;
    }

    /** Whole-percent usage for display, or null when there is no quota. */
    public function usagePercent(): ?int
    {
        if ($this->traffic_quota_bytes === null || $this->traffic_quota_bytes === 0) {
            return null;
        }

        return min(100, intdiv($this->traffic_used_bytes * 100, $this->traffic_quota_bytes));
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProxyProduct::class, 'proxy_product_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function providerOrderAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class);
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function fxQuote(): BelongsTo
    {
        return $this->belongsTo(FxQuote::class);
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(ProxyCredential::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProxyOrderEvent::class);
    }

    public function usageSnapshots(): HasMany
    {
        return $this->hasMany(ProxyUsageSnapshot::class);
    }

    public function usageCharges(): HasMany
    {
        return $this->hasMany(ProxyUsageCharge::class);
    }

    public function abuseReports(): HasMany
    {
        return $this->hasMany(ProxyAbuseReport::class);
    }
}