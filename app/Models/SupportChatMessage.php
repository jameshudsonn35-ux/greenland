<?php

namespace App\Models;

use App\Enums\ChatRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ChatRole $role
 * @property string $body
 * @property string $source
 * @property array<string, mixed>|null $meta
 */
class SupportChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'support_chat_session_id', 'role', 'body', 'source', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'role' => ChatRole::class,
            'meta' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SupportChatSession::class, 'support_chat_session_id');
    }
}
