<?php

namespace App\Models;

use App\Enums\MessageSender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SupportTicketMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'support_ticket_id', 'sender_type', 'user_id', 'admin_id', 'body', 'is_internal_note', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'sender_type' => MessageSender::class,
            'is_internal_note' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SupportTicket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function staffAuthor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    /** @return MorphMany<MessageAttachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(MessageAttachment::class, 'messageable');
    }

    public function scopeVisibleToCustomer(Builder $query): Builder
    {
        return $query->where('is_internal_note', false);
    }

    /** Messages the given side has not read yet (sent by the other side). */
    public function scopeUnreadFor(Builder $query, MessageSender $reader): Builder
    {
        return $query->whereNull('read_at')->where('sender_type', '!=', $reader->value);
    }

    public function isFromStaff(): bool
    {
        return $this->sender_type === MessageSender::Staff;
    }

    public function markRead(): bool
    {
        return $this->read_at === null && $this->forceFill(['read_at' => now()])->save();
    }

    public function hasAttachments(): bool
    {
        return $this->attachments()->exists();
    }
}
