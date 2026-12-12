<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DisputeMessage extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    /** @return BelongsTo<OrderDispute, $this> */
    public function dispute(): BelongsTo
    {
        return $this->belongsTo(OrderDispute::class, 'order_dispute_id');
    }

    /** @return MorphMany<MessageAttachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(MessageAttachment::class, 'messageable');
    }
}
