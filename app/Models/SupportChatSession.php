<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportChatSession extends Model
{
    use HasFactory, OwnedByUser;

    protected $fillable = [
        'user_id', 'status', 'miss_count', 'last_activity_at', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'miss_count' => 'integer',
            'last_activity_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportChatMessage::class)->orderBy('created_at');
    }
}
