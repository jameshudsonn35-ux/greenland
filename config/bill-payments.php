<?php

return [
    'checkout_enabled' => (bool) env('BILL_PAYMENT_CHECKOUT_ENABLED', false),
    'provider_environment' => env('BILL_PAYMENT_PROVIDER_ENVIRONMENT', 'production'),
    'orders_per_page' => 6,
    'purchase_limit_per_minute' => (int) env('BILL_PAYMENT_PURCHASE_LIMIT_PER_MINUTE', 5),
    'queue' => env('BILL_PAYMENT_QUEUE', 'bill-payments'),
    'reconciliation_interval_seconds' => (int) env('BILL_PAYMENT_RECONCILIATION_INTERVAL_SECONDS', 60),
    'refund_retry_limit' => (int) env('BILL_PAYMENT_REFUND_RETRY_LIMIT', 8),
    'default_markup_percent' => env('BILL_PAYMENT_DEFAULT_MARKUP_PERCENT', '0'),
    'http' => [
        'connect_timeout_seconds' => (int) env('BILL_PAYMENT_CONNECT_TIMEOUT_SECONDS', 5),
        'timeout_seconds' => (int) env('BILL_PAYMENT_TIMEOUT_SECONDS', 15),
    ],
];
