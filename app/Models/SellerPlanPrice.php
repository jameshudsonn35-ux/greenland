<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerPlanPrice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:8', 'is_active' => 'boolean', 'effective_from' => 'datetime', 'effective_to' => 'datetime'];
    }

    /** @return BelongsTo<SellerPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SellerPlan::class, 'seller_plan_id');
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }
}
