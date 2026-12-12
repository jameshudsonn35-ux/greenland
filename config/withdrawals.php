<?php

return [
    // Gateway drivers allowed to PAY OUT. The adapters arrive in stage W2; until then nothing is sent to a provider.
    'drivers' => ['paystack', 'flutterwave'],

    'limits' => ['requests_per_minute' => 3, 'max_open' => 3, 'account_changes_per_hour' => 5],
    'review' => ['recent_deposit_hours' => 24],

    'channels' => ['bank', 'mobile_money'],
    'account_number_patterns' => [
        'NG' => '/^\d{10}$/',
        'GH' => '/^\d{8,16}$/',
        'default' => '/^[A-Za-z0-9]{6,34}$/',
    ],
    'phone_pattern' => '/^\+?\d{8,15}$/',
    'holder_pattern' => "/^[\\p{L}][\\p{L} .'-]{2,79}$/u",
];