<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopupProviderAccount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:8',
            'balance_checked_at' => 'datetime',
            'markup_percent' => 'decimal:2',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
            'last_failed_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }
}
