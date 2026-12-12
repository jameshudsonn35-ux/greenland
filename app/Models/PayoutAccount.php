<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayoutAccount extends Model
{
    use HasDisplayMedia, SoftDeletes;

    protected $guarded = ['id'];

    // Never expose ciphertext or tokens in JSON/API responses.
    protected $hidden = ['destination_ciphertext', 'provider_token', 'fingerprint'];

    protected function casts(): array
    {
        return [
            'destination_ciphertext' => 'encrypted',
            'provider_token' => 'encrypted',
            'is_default' => 'boolean',
            'verified_at' => 'datetime', 'last_used_at' => 'datetime',
            'cooling_off_until' => 'datetime', 'disabled_at' => 'datetime',
        ];
    }

    public function isUsableForPayout(): bool
    {
        return $this->status === 'verified'
            && ($this->cooling_off_until === null || $this->cooling_off_until->isPast());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PayoutAccountAudit::class);
    }
}