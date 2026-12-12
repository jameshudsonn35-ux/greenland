<?php

namespace App\Models;

use App\Enums\ProxyCredentialStatus;
use App\Enums\ProxyProtocol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Customer-facing proxy login. The secret payload is encrypted with APP_KEY and hidden from
 * serialization. Showing it to a user or staff member must go through a service that records a
 * credentials_revealed event and calls recordReveal().
 */
class ProxyCredential extends Model
{
    protected $fillable = [
        'proxy_order_id',
        'label',
        'protocol',
        'host',
        'port',
        'ip_address_masked',
        'credentials',
        'expires_at',
    ];

    protected $hidden = ['credentials'];

    protected $attributes = [
        'status' => 'active',
        'reveal_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'protocol' => ProxyProtocol::class,
            'status' => ProxyCredentialStatus::class,
            'credentials' => 'encrypted:array',
            'port' => 'integer',
            'reveal_count' => 'integer',
            'expires_at' => 'datetime',
            'first_revealed_at' => 'datetime',
            'last_revealed_at' => 'datetime',
            'rotated_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return $this->status === ProxyCredentialStatus::Active
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** Atomically counts a reveal (safe under concurrent requests), then refreshes this model. */
    public function recordReveal(): void
    {
        $now = now();

        $this->newQuery()->whereKey($this->getKey())->increment('reveal_count', 1, ['last_revealed_at' => $now]);
        $this->newQuery()->whereKey($this->getKey())->whereNull('first_revealed_at')->update(['first_revealed_at' => $now]);

        $this->refresh();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProxyOrder::class, 'proxy_order_id');
    }
}