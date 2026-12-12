<?php

namespace App\Models;

use App\Enums\SellerPlanSubscriptionStatus;
use App\Enums\SellerSubscriptionEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerSubscriptionEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => SellerSubscriptionEventType::class,
            'from_status' => SellerPlanSubscriptionStatus::class,
            'to_status' => SellerPlanSubscriptionStatus::class,
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SellerPlanSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SellerPlanSubscription::class, 'seller_plan_subscription_id');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
