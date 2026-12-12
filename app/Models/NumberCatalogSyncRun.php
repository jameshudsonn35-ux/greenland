<?php

namespace App\Models;

use App\Enums\NumberSyncStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NumberCatalogSyncRun extends Model
{
    protected $attributes = [
        'status' => 'running',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => NumberSyncStatus::class,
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
}
