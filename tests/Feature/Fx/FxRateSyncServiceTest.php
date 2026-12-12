<?php

use App\Models\FxProvider;
use App\Models\FxRateSnapshot;
use App\Services\Fx\FxRateSyncService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\FxProviderSeeder;
use Illuminate\Support\Facades\Http;

it('stores synced rates against the FX provider referenced by snapshots', function () {
    $this->seed(CurrencySeeder::class);
    $this->seed(FxProviderSeeder::class);
    Http::preventStrayRequests();
    Http::fake([
        'api.frankfurter.dev/v1/latest*' => Http::response([
            'base' => 'USD',
            'date' => now()->toDateString(),
            'rates' => ['NGN' => 1500],
        ]),
    ]);

    $result = app(FxRateSyncService::class)->sync([
        'provider' => 'frankfurter',
        'currencies' => ['NGN'],
        'force' => true,
    ]);

    $fxProvider = FxProvider::query()->where('slug', 'frankfurter')->firstOrFail();
    $snapshot = FxRateSnapshot::query()
        ->where('fx_provider_id', $fxProvider->getKey())
        ->where('base_currency', 'USD')
        ->where('quote_currency', 'NGN')
        ->firstOrFail();

    expect($result['written'])->toBe(1)
        ->and($snapshot->rate)->toBe('1500.000000000000')
        ->and($snapshot->quality_status)->toBe('ok');
});
