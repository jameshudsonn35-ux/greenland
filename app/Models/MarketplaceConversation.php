<?php

namespace App\Models;

use App\Enums\MarketplaceConversationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MarketplaceConversation extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'public_id'];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'status' => MarketplaceConversationStatus::class,
            'last_message_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MarketplaceConversation $conversation): void {
            $conversation->public_id ??= (string) Str::ulid();

            if ($conversation->buyer_id === $conversation->seller_id) {
                throw new InvalidArgumentException('A marketplace conversation requires two different users.');
            }

            $buyer = User::find($conversation->buyer_id);
            $seller = User::find($conversation->seller_id);

            if ($buyer && $seller && $buyer->isBlockedFrom($seller)) {
                throw new InvalidArgumentException('Blocked users cannot create a marketplace conversation.');
            }
        });
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MarketplaceMessage::class, 'conversation_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MarketplaceConversationRead::class, 'conversation_id');
    }

    public function orderMessages(): HasMany
    {
        return $this->hasMany(OrderMessage::class, 'conversation_id');
    }

    public function unreadMessagesFor(User $user): int
    {
        $read = $this->reads()->where('user_id', $user->id)->first();
        $query = $this->messages();

        if (! $read?->last_read_message_id) {
            return $query
                ->where(function ($messages) use ($user): void {
                    $messages->whereNull('sender_id')
                        ->orWhere('sender_id', '!=', $user->id);
                })
                ->count();
        }

        return $query
            ->where('id', '>', $read->last_read_message_id)
            ->where(function ($messages) use ($user): void {
                $messages->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $user->id);
            })
            ->count();
    }

    public function markMessagesRead(User $user): void
    {
        $latestMessageId = $this->messages()->reorder()->latest('id')->value('id');

        $this->reads()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'last_read_message_id' => $latestMessageId,
                'last_read_at' => now(),
            ],
        );
    }
}
