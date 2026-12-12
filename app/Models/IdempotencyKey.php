<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['response_snapshot' => 'array', 'locked_until' => 'datetime', 'expires_at' => 'datetime'];
    }
}