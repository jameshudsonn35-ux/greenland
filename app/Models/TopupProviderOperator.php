<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopupProviderOperator extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'supports_airtime' => 'boolean',
            'supports_data' => 'boolean',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(TopupOperator::class, 'topup_operator_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(TopupProduct::class);
    }
}
