<?php

namespace App\Models;

use App\Enums\GiftDeliveryEventSource;
use App\Enums\GiftDeliveryStatus;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftDeliveryEvent extends Model
{
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['provider_status', 'note'];

    protected function casts(): array
    {
        return [
            'previous_status' => GiftDeliveryStatus::class,
            'status' => GiftDeliveryStatus::class,
            'source' => GiftDeliveryEventSource::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function giftDelivery(): BelongsTo
    {
        return $this->belongsTo(GiftDelivery::class);
    }
}
