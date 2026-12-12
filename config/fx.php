<?php

use App\Services\Fx\Adapters\CurrencyLayerAdapter;
use App\Services\Fx\Adapters\ExchangeRateApiAdapter;
use App\Services\Fx\Adapters\ExchangeRateApiOpenAdapter;
use App\Services\Fx\Adapters\FixerAdapter;
use App\Services\Fx\Adapters\FrankfurterAdapter;
use App\Services\Fx\Adapters\OpenExchangeRatesAdapter;

return [
    // Platform accounting/display base. Rates are stored as: quote units per 1 base unit.
    'base_currency' => env('FX_BASE_CURRENCY', 'USD'),

    // A snapshot older than this (minutes) is flagged stale. 1560 = 26h, suits daily sources.
    'max_staleness_minutes' => (int) env('FX_MAX_STALENESS_MINUTES', 1560),

    // Flag a rate as "suspect" if it moved more than this percent versus the previous snapshot.
    'max_jump_percent' => 20,

    // provider slug => adapter class
    'adapters' => [
        'frankfurter'          => FrankfurterAdapter::class,
        'exchangerate_api_open' => ExchangeRateApiOpenAdapter::class,
        'exchangerate_api'     => ExchangeRateApiAdapter::class,
        'openexchangerates'    => OpenExchangeRatesAdapter::class,
        'fixer'                => FixerAdapter::class,
        'currencylayer'        => CurrencyLayerAdapter::class,
    ],

    /*
     | Per-provider settings. Keys are read from .env HERE (config files may call env();
     | application code must not, or `php artisan config:cache` will break it).
     | min_interval_minutes: do not re-fetch sooner. Check YOUR plan's refresh interval and quota.
     */
    'providers' => [
        'frankfurter' => [
            'label' => 'Frankfurter (ECB)',
            'base_url' => env('FRANKFURTER_BASE_URL', 'https://api.frankfurter.dev/v1'),
            'min_interval_minutes' => 360,
        ],
        'exchangerate_api_open' => [
            'label' => 'ExchangeRate-API (open access)',   // attribution required: "Rates By Exchange Rate API"
            'base_url' => env('EXCHANGERATE_API_OPEN_URL', 'https://open.er-api.com/v6'),
            'min_interval_minutes' => 720,
        ],
        'exchangerate_api' => [
            'label' => 'ExchangeRate-API',
            'base_url' => env('EXCHANGERATE_API_URL', 'https://v6.exchangerate-api.com/v6'),
            'key' => env('EXCHANGERATE_API_KEY'),
            'min_interval_minutes' => 60,
        ],
        'openexchangerates' => [
            'label' => 'Open Exchange Rates',
            'base_url' => env('OPEN_EXCHANGE_RATES_URL', 'https://openexchangerates.org/api'),
            'key' => env('OPEN_EXCHANGE_RATES_APP_ID'),
            'bases' => ['USD'],                 // free plan. Paid plans may allow other bases: edit here.
            'min_interval_minutes' => 60,
        ],
        'fixer' => [
            'label' => 'Fixer',
            'base_url' => env('FIXER_BASE_URL', 'http://data.fixer.io/api'),   // free plan is HTTP only
            'key' => env('FIXER_API_KEY'),
            'bases' => ['EUR'],                 // free plan. Rates are converted to our base automatically.
            'min_interval_minutes' => 1440,     // free plans have small monthly quotas
        ],
        'currencylayer' => [
            'label' => 'currencylayer',
            'base_url' => env('CURRENCYLAYER_BASE_URL', 'http://api.currencylayer.com'),
            'key' => env('CURRENCYLAYER_API_KEY'),
            'bases' => ['USD'],
            'min_interval_minutes' => 1440,
        ],
    ],
];