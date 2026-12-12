<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** For any model with a user_id: relation, scope and an ownership check for policies. */
trait OwnedByUser
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        return $query->where($this->qualifyColumn('user_id'), $user instanceof User ? $user->getKey() : $user);
    }

    public function isOwnedBy(User|int|null $user): bool
    {
        if ($user === null) {
            return false;
        }

        return (int) $this->user_id === (int) ($user instanceof User ? $user->getKey() : $user);
    }
}