<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProviderAccount extends Model
{
    protected $fillable = [
        'provider_id', 'environment', 'label', 'credential_refs', 'webhook_secret_ref',
        'secret_version', 'status', 'last_checked_at', 'last_rotated_at',
    ];

    protected function casts(): array
    {
        return [
            'credential_refs' => 'array',
            'last_checked_at' => 'datetime',
            'last_rotated_at' => 'datetime',
        ];
    }

    // Only the env NAMES are stored, so nothing here is secret. Still, never serialize to the browser.
    protected $hidden = ['credential_refs', 'webhook_secret_ref'];

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return HasMany<PaymentGateway, $this> */
    public function paymentGateways(): HasMany
    {
        return $this->hasMany(PaymentGateway::class);
    }

    public function topupSettings(): HasOne
    {
        return $this->hasOne(TopupProviderAccount::class);
    }

    public function billProducts(): HasMany
    {
        return $this->hasMany(BillProduct::class);
    }

    public function billOrders(): HasMany
    {
        return $this->hasMany(BillOrder::class);
    }

    public function proxyOrders(): HasMany
    {
        return $this->hasMany(ProxyOrder::class);
    }

    public function proxyCatalogSyncRuns(): HasMany
    {
        return $this->hasMany(ProxyCatalogSyncRun::class);
    }
}
