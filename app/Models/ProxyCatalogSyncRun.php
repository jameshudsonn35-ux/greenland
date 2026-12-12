<?php

namespace App\Models;

use App\Enums\ProxySyncStatus;
use App\Enums\ProxyCatalogSyncTrigger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

class ProxyCatalogSyncRun extends Model
{
    protected $fillable = [
        'provider_id',
        'provider_account_id',
        'provider_api',
        'status',
        'triggered_by',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProxySyncStatus::class,
            'triggered_by' => ProxyCatalogSyncTrigger::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'products_seen' => 'integer',
            'products_created' => 'integer',
            'products_updated' => 'integer',
            'products_deactivated' => 'integer',
            'summary' => 'array',
        ];
    }

    public static function start(
        Provider $provider,
        string $providerApi,
        ProxyCatalogSyncTrigger $triggeredBy = ProxyCatalogSyncTrigger::Scheduler,
        ?ProviderAccount $providerAccount = null,
    ): static
    {
        return static::create([
            'provider_id' => $provider->getKey(),
            'provider_account_id' => $providerAccount?->getKey(),
            'provider_api' => $providerApi,
            'status' => ProxySyncStatus::Running,
            'triggered_by' => $triggeredBy,
            'started_at' => now(),
        ]);
    }

    /**
     * @param  array<string, int>  $counters  products_seen, products_created, products_updated, products_deactivated
     * @param  array<string, mixed>  $summary
     */
    public function finish(ProxySyncStatus $status, array $counters = [], ?string $errorCode = null, array $summary = []): void
    {
        $this->forceFill([
            ...Arr::only($counters, ['products_seen', 'products_created', 'products_updated', 'products_deactivated']),
            'status' => $status,
            'finished_at' => now(),
            'error_code' => $errorCode,
            'summary' => $summary === [] ? null : $summary,
        ])->save();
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