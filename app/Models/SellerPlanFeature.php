<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $feature_key
 * @property string $label
 * @property string $value_type
 * @property bool $bool_value
 * @property int|null $limit_value
 * @property bool $is_unlimited
 * @property string|null $text_value
 */
class SellerPlanFeature extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bool_value' => 'boolean', 'is_unlimited' => 'boolean', 'limit_value' => 'integer'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SellerPlan::class, 'seller_plan_id');
    }
}