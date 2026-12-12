<?php

namespace App\Models;

use App\Enums\SocialMediaServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialMediaService extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'service_type' => SocialMediaServiceType::class,
            'allowed_target_types' => 'array',
            'refill_supported' => 'boolean',
            'cancel_supported' => 'boolean',
            'guarantee_days' => 'integer',
            'meta' => 'array',
        ];
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(SocialMediaPlatform::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
