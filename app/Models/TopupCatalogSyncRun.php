<?php

namespace App\Models;

use App\Enums\TopupSyncStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopupCatalogSyncRun extends Model
{
    protected $attributes = [
        'status' => 'running',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => TopupSyncStatus::class,
            'records_seen' => 'integer',
            'records_created' => 'integer',
            'records_updated' => 'integer',
            'records_failed' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }
}
