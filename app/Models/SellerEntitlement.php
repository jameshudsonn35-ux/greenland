<?php

namespace App\Models;

use App\Enums\SellerFeatureKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $feature_key
 * @property bool $bool_value
 * @property int|null $limit_value
 * @property bool $is_unlimited
 */
class SellerEntitlement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bool_value' => 'boolean', 'is_unlimited' => 'boolean', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feature(): ?SellerFeatureKey
    {
        return SellerFeatureKey::tryFrom($this->feature_key);
    }
}
