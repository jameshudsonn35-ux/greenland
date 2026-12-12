<?php

namespace App\Models;

use App\Enums\OrderMessageSenderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class OrderMessage extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['meta'];

    protected function casts(): array
    {
        return [
            'sender_type' => OrderMessageSenderType::class,
            'is_internal' => 'boolean',
            'meta' => 'array',
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(OrderMessageRead::class, 'last_read_message_id');
    }

    public function marketplaceConversation(): BelongsTo
    {
        return $this->belongsTo(MarketplaceConversation::class, 'conversation_id');
    }

    /** @return MorphMany<MessageAttachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(MessageAttachment::class, 'messageable');
    }
}
