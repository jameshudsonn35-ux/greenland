<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class MarketplaceMessage extends Model
{
    protected $guarded = ['id', 'public_id'];

    protected $hidden = ['meta'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'meta' => 'array',
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MarketplaceMessage $message): void {
            $message->public_id ??= (string) Str::ulid();
        });

        static::created(function (MarketplaceMessage $message): void {
            $message->conversation()->update(['last_message_at' => $message->created_at]);
        });
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MarketplaceConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** @return MorphMany<MessageAttachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(MessageAttachment::class, 'messageable');
    }
}
