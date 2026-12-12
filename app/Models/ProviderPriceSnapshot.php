<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderPriceSnapshot extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['provider_cost' => 'decimal:8', 'captured_at' => 'datetime'];
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ProviderServiceMapping::class, 'provider_service_mapping_id');
    }
}