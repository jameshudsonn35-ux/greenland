<?php

namespace App\Models;

use App\Enums\MessageSender;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Concerns\HasReference;
use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property TicketCategory $category
 * @property TicketPriority $priority
 * @property TicketStatus $status
 * @property string $reference
 * @property string $subject
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $last_reply_at
 * @property string|null $last_reply_by
 * @property Carbon|null $first_response_at
 * @property Carbon|null $created_at
 */
class SupportTicket extends Model
{
    use HasFactory, HasReference, OwnedByUser;

    protected $fillable = [
        'reference', 'user_id', 'assigned_admin_id', 'subject', 'category', 'priority', 'status',
        'related_type', 'related_id', 'last_reply_at', 'last_reply_by', 'first_response_at',
        'resolved_at', 'closed_at', 'rating', 'rating_comment', 'meta',
    ];

    protected static function referencePrefix(): string
    {
        return 'TKT';
    }

    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'last_reply_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'rating' => 'integer',
            'meta' => 'array',
        ];
    }

    /** @return HasMany<SupportTicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->orderBy('created_at');
    }

    /** Messages a customer may see (staff-only notes removed). */
    /** @return HasMany<SupportTicketMessage, $this> */
    public function publicMessages(): HasMany
    {
        return $this->messages()->where('is_internal_note', false);
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    /** @return HasMany<SupportTicketAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(SupportTicketAssignment::class)->orderBy('assigned_at');
    }

    /** @return MorphTo<Model, $this> */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]);
    }

    public function scopeAssignedTo(Builder $query, Admin|int $admin): Builder
    {
        return $query->where('assigned_admin_id', $admin instanceof Admin ? $admin->getKey() : $admin);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('assigned_admin_id')->open();
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    /** Update the ticket's state after a reply from the user or staff. */
    public function recordReply(MessageSender $by): void
    {
        $this->last_reply_at = now();
        $this->last_reply_by = $by->value;

        if ($by === MessageSender::Staff) {
            $this->first_response_at ??= now();
            $this->status = TicketStatus::AwaitingUser;
        } elseif ($by === MessageSender::User) {
            $this->status = TicketStatus::AwaitingSupport;
        }

        $this->save();
    }

    public function resolve(): bool
    {
        return $this->forceFill(['status' => TicketStatus::Resolved, 'resolved_at' => now()])->save();
    }

    public function close(): bool
    {
        return $this->forceFill(['status' => TicketStatus::Closed, 'closed_at' => now()])->save();
    }

    public function reopen(): bool
    {
        return $this->forceFill([
            'status' => TicketStatus::Open, 'resolved_at' => null, 'closed_at' => null,
        ])->save();
    }

    public function rate(int $stars, ?string $comment = null): bool
    {
        return $this->forceFill([
            'rating' => max(1, min(5, $stars)),
            'rating_comment' => $comment,
        ])->save();
    }

    /** Minutes until the first staff reply, or null if nobody has replied. */
    public function firstResponseMinutes(): ?int
    {
        return $this->first_response_at
            ? (int) $this->created_at->diffInMinutes($this->first_response_at)
            : null;
    }
}
