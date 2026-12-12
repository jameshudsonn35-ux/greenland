<?php

namespace App\Models;

use App\Enums\PremiumFieldType;
use App\Enums\PremiumFulfillmentMethod;
use App\Enums\PremiumOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PremiumOrder extends Model
{
    protected $fillable = [
        'fulfillment_method',
        'recipient_ciphertext', 'primary_identifier_type', 'primary_identifier_masked', 'region_code',
        'activation_guide_snapshot', 'instructions_snapshot', 'estimated_fulfillment_minutes',
    ];

    protected $guarded = [
        'id', 'order_item_id', 'premium_plan_id', 'provider_id', 'provider_service_mapping_id',
        'provider_order_attempt_id', 'status', 'provider_product_code', 'failure_code',
        'recipient_redacted_at', 'started_at', 'awaiting_recipient_at', 'manual_review_at',
        'completed_at', 'failed_at', 'canceled_at',
    ];

    protected $hidden = [
        'recipient_ciphertext', 'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'status' => PremiumOrderStatus::class,
            'fulfillment_method' => PremiumFulfillmentMethod::class,
            'recipient_ciphertext' => 'encrypted:array',
            'primary_identifier_type' => PremiumFieldType::class,
            'activation_guide_snapshot' => 'array',
            'estimated_fulfillment_minutes' => 'integer',
            'recipient_redacted_at' => 'datetime',
            'started_at' => 'datetime',
            'awaiting_recipient_at' => 'datetime',
            'manual_review_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PremiumPlan::class, 'premium_plan_id')->withTrashed();
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ProviderServiceMapping::class, 'provider_service_mapping_id');
    }

    public function providerAttempt(): BelongsTo
    {
        return $this->belongsTo(ProviderOrderAttempt::class, 'provider_order_attempt_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PremiumOrderEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', PremiumOrderStatus::activeValues());
    }
}
