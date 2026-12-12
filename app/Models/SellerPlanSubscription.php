<?php

namespace App\Models;

use App\Enums\SellerPlanSubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SellerPlanSubscription extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SellerPlanSubscriptionStatus::class,
            'amount' => 'decimal:8', 'commission_rate_snapshot' => 'decimal:4',
            'auto_renew' => 'boolean', 'cancel_at_period_end' => 'boolean',
            'current_period_start' => 'datetime', 'current_period_end' => 'datetime',
            'trial_ends_at' => 'datetime', 'grace_ends_at' => 'datetime',
            'canceled_at' => 'datetime', 'ended_at' => 'datetime',
        ];
    }

    public function grantsAccess(): bool
    {
        return in_array($this->status, [
            SellerPlanSubscriptionStatus::Trialing,
            SellerPlanSubscriptionStatus::Active,
        ], true)
            || ($this->status === SellerPlanSubscriptionStatus::Grace && $this->grace_ends_at?->isFuture());
    }

    public function syncEntitlements(): void
    {
        foreach ($this->plan->features as $feature) {
            $this->user->sellerEntitlements()->updateOrCreate(
                ['feature_key' => $feature->feature_key],
                [
                    'seller_plan_subscription_id' => $this->id,
                    'bool_value' => $feature->bool_value,
                    'limit_value' => $feature->limit_value,
                    'is_unlimited' => $feature->is_unlimited,
                    'expires_at' => $this->grace_ends_at
                        ?? $this->current_period_end
                        ?? $this->trial_ends_at,
                ],
            );
        }
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<SellerPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SellerPlan::class, 'seller_plan_id');
    }

    /** @return HasMany<SellerSubscriptionInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(SellerSubscriptionInvoice::class);
    }

    /** @return HasMany<SellerSubscriptionEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(SellerSubscriptionEvent::class)->orderBy('occurred_at');
    }
}
