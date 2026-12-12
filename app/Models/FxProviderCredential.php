<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FxProviderCredential extends Model
{
    protected $fillable = [
        'fx_provider_id',
        'environment',
        'credential_refs',
        'secret_version',
        'status',
        'last_checked_at',
        'last_rotated_at',
    ];

    protected $hidden = ['credential_refs'];

    protected function casts(): array
    {
        return [
            'credential_refs' => 'array',
            'last_checked_at' => 'datetime',
            'last_rotated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FxProvider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(FxProvider::class, 'fx_provider_id');
    }
}
