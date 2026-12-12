<?php

return [
    'message_retention_days' => (int) env('NUMBER_MESSAGE_RETENTION_DAYS', 30),

    'services' => [
        ['slug' => 'whatsapp', 'name' => 'WhatsApp', 'description' => 'Temporary number verification for WhatsApp.'],
        ['slug' => 'telegram', 'name' => 'Telegram', 'description' => 'Temporary number verification for Telegram.'],
        ['slug' => 'facebook', 'name' => 'Facebook', 'description' => 'Temporary number verification for Facebook.'],
        ['slug' => 'instagram', 'name' => 'Instagram', 'description' => 'Temporary number verification for Instagram.'],
        ['slug' => 'google', 'name' => 'Google', 'description' => 'Temporary number verification for Google.'],
        ['slug' => 'tiktok', 'name' => 'TikTok', 'description' => 'Temporary number verification for TikTok.'],
    ],

    'ui' => [
        'orders_per_page' => 8,
        'service_marks' => [
            'whatsapp' => ['code' => 'WA', 'color' => '#25D366'],
            'telegram' => ['code' => 'TG', 'color' => '#229ED9'],
            'facebook' => ['code' => 'f', 'color' => '#1877f2'],
            'instagram' => ['code' => 'IG', 'color' => '#e1306c'],
            'google' => ['code' => 'G', 'color' => '#ea4335'],
            'tiktok' => ['code' => 'TT', 'color' => '#334155'],
        ],
    ],

    'limits' => [
        'per_minute_user' => (int) env('NUMBER_UI_LIMIT_USER', 60),
        'per_minute_ip' => (int) env('NUMBER_UI_LIMIT_IP', 150),
        'poll_per_minute_user' => (int) env('NUMBER_UI_POLL_LIMIT_USER', 40),
    ],

    'offers' => [
        'approved_review_status' => env('NUMBER_OFFER_APPROVED_STATUS', 'approved'),
        'max_stock_age_minutes' => (int) env('NUMBER_OFFER_MAX_STOCK_AGE', 30),
        'max_shown' => 12,
    ],

    // Background polling of the provider. Customers never trigger provider calls.
    'poll' => [
        'interval_seconds' => 4,
        'grace_seconds' => 120, // how long past expiry we wait before flagging an order for review
    ],

    // Used by numbers:sync-pvapins when it creates DRAFT offers. Prices are never published automatically.
    'pricing' => [
        'markup_percent' => (int) env('NUMBER_MARKUP_PERCENT', 60),
        'minimum_sell_price' => env('NUMBER_MIN_SELL_PRICE', '0.10'),
    ],

    'providers' => [
        'pvapins' => [
            'base_url' => env('PVAPINS_BASE_URL', 'https://api.pvapins.com'),
            'environment' => 'production', // PVAPins documents no sandbox
            'connect_timeout' => 5,
            'timeout' => 15,
            // Documented: a retry with the same Idempotency-Key returns the original order for 30 minutes.
            // Keep false until you have confirmed that in a tiny live test.
            'idempotent_retry' => (bool) env('PVAPINS_IDEMPOTENT_RETRY', false),
            // Our service slug => the display name used on PVAPins (matched against GET /api/v1/services).
            'service_names' => [
                'whatsapp' => 'Whatsapp',
                'telegram' => 'Telegram',
                'facebook' => 'Facebook',
                'instagram' => 'Instagram',
                'google' => 'Gmail',
                'tiktok' => 'TikTok',
            ],
        ],
    ],
];