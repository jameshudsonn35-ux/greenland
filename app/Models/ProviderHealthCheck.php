<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderHealthCheck extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider_id', 'capability', 'check_type', 'status', 'latency_ms', 'safe_error_code', 'checked_at',
    ];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}