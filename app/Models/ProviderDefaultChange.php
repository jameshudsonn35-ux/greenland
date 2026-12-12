<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderDefaultChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'capability', 'country_code', 'from_provider_id', 'to_provider_id', 'admin_id', 'reason', 'ip_address',
    ];

    public function fromProvider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'from_provider_id');
    }

    public function toProvider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'to_provider_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}