<?php

use App\Services\Providers\Proxies\Adapters\IproyalResidentialAdapter;
use App\Services\Providers\Proxies\Adapters\LocalProxySandboxAdapter;

/*
 * Proxy provider API settings. Secrets are read ONLY from environment variables here.
 * proxy_products.provider_api and proxy_orders.provider_api hold one of the keys below.
 *
 * 'credentials' are the secret values; 'env' names the variable each one comes from
 * (safe to display). Every key under 'credentials' is required for an API to be usable.
 * Always call env() only in config files so `php artisan config:cache` works in production.
 */
return [
    'copy' => [
        'page' => [
            'eyebrow' => 'Greenland proxy services',
            'title' => 'Proxy services',
            'description' => 'Browse approved proxy offers, pay from your wallet and manage your access here.',
            'browse_offers_button' => 'Browse offers',
            'my_proxies_button' => 'My proxies',
            'how_it_works_button' => 'How it works',
        ],
        'how_it_works' => [
            'title' => 'How proxy services work',
            'intro' => 'Choose an approved offer, review its limits and follow your order from setup to access.',
            'steps' => [
                [
                    'title' => 'Choose an approved offer',
                    'description' => 'Compare the proxy type, location, protocols, rotation, price and any identity requirements before choosing.',
                ],
                [
                    'title' => 'Review quantity and terms',
                    'description' => 'Set the number of IPs or traffic amount, check the wallet total and read the offer’s acceptable-use terms.',
                ],
                [
                    'title' => 'Pay from your wallet',
                    'description' => 'Confirm the order to charge the displayed total from your wallet. Provider setup and order status will appear in My proxies.',
                ],
                [
                    'title' => 'Manage your access',
                    'description' => 'Track provisioning and traffic usage in My proxies. When access is ready, reveal its credentials from the order.',
                ],
            ],
            'note' => 'Use proxy access lawfully and only where permitted. Follow the provider’s terms and do not use proxies to evade bans, access controls or other safeguards.',
            'close' => 'Close',
        ],
        'checkout' => [
            'title' => 'Review and order',
            'description' => 'Check the quantity, total and acceptable-use terms before payment.',
        ],
        'orders' => [
            'title' => 'My proxy orders',
            'description' => 'Provisioning status, traffic usage and access credentials for your orders.',
            'view_details' => 'View details',
        ],
        'detail' => [
            'back' => 'Back to My proxies',
            'reference' => 'Order :reference',
            'progress_title' => 'Order progress',
            'progress' => [
                'ordered' => 'Ordered',
                'setup' => 'Provider setup',
                'access_ready' => 'Access ready',
                'expires' => 'Expires',
                'waiting' => 'Waiting',
                'in_progress' => 'In progress',
                'review' => 'Under review',
                'stopped' => 'Stopped',
                'complete' => 'Complete',
                'not_available' => 'Not available',
                'expired' => 'Expired',
            ],
            'credentials' => [
                'title' => 'Connection details',
                'description' => 'Connection credentials are revealed only when access is active. Every reveal is recorded.',
                'provisioning' => 'Credentials will appear here when the provider finishes setting up this order.',
                'unavailable' => 'No active connection credentials are available for this order.',
                'host' => 'Host',
                'port' => 'Port',
                'ip_address' => 'IP address',
                'username' => 'Username',
                'password' => 'Password',
                'protocol' => 'Protocol',
                'reveal' => 'Reveal credentials',
                'hide' => 'Hide credentials',
                'revealed_count' => 'Revealed :count times',
                'last_revealed' => 'Last revealed :time',
                'not_revealed' => 'Not revealed yet',
            ],
            'summary' => [
                'title' => 'Order summary',
                'type' => 'Proxy type',
                'location' => 'Location',
                'rotation' => 'Rotation',
                'protocols' => 'Protocol',
                'quantity' => 'Quantity',
                'term' => 'Term',
                'paid' => 'Paid',
                'ordered' => 'Ordered',
                'expires' => 'Expires',
                'not_available' => 'Not available',
            ],
            'usage' => [
                'title' => 'Usage',
                'traffic_used' => 'Traffic used',
                'remaining' => ':amount GB remaining',
                'time_remaining' => 'Time remaining',
                'ended' => 'This plan has ended.',
                'term' => ':days days',
            ],
            'help' => [
                'title' => 'Need help?',
                'description' => 'Contact support about this order and include its reference.',
                'button' => 'Contact support',
            ],
        ],
    ],

    'http_timeout_seconds' => (int) env('PROXY_HTTP_TIMEOUT_SECONDS', 20),
    'usage_sync_interval_minutes' => max(1, (int) env('PROXY_USAGE_SYNC_INTERVAL_MINUTES', 15)),
    'queue' => env('PROXY_QUEUE', 'default'),
    'provisioning_stuck_minutes' => max(1, (int) env('PROXY_PROVISIONING_STUCK_MINUTES', 10)),

    'apis' => [
        'local_sandbox' => [
            'provider_slug' => 'local-proxy-sandbox',
            'label' => 'Local proxy simulation (no real proxy access)',
            'enabled' => true,
            'account_environment' => 'sandbox',
            'base_url' => 'http://local.invalid',
            'auth' => 'none',
            'adapter' => LocalProxySandboxAdapter::class,
            'credentials' => [],
            'env' => [],
        ],

        'iproyal_reseller' => [
            'provider_slug' => 'iproyal',
            'label' => 'IPRoyal reseller API (static ISP, datacenter, mobile)',
            'enabled' => (bool) env('PROXY_IPROYAL_RESELLER_ENABLED', false),
            'base_url' => env('PROXY_IPROYAL_RESELLER_BASE_URL', 'https://apid.iproyal.com/v1/reseller'),
            'auth' => 'header:X-Access-Token',
            'credentials' => ['access_token' => env('PROXY_IPROYAL_RESELLER_ACCESS_TOKEN')],
            'env' => ['access_token' => 'PROXY_IPROYAL_RESELLER_ACCESS_TOKEN'],
        ],

        'iproyal_residential' => [
            'provider_slug' => 'iproyal',
            'label' => 'IPRoyal residential API (traffic, sub-users)',
            'enabled' => (bool) env('PROXY_IPROYAL_RESIDENTIAL_ENABLED', false),
            'base_url' => env('PROXY_IPROYAL_RESIDENTIAL_BASE_URL', 'https://resi-api.iproyal.com/v1'),
            'auth' => 'bearer',
            'adapter' => IproyalResidentialAdapter::class,
            'options' => [
                'gateway_host' => env('PROXY_IPROYAL_RESIDENTIAL_GATEWAY_HOST', 'geo.iproyal.com'),
                'gateway_port' => (int) env('PROXY_IPROYAL_RESIDENTIAL_GATEWAY_PORT', 12321),
            ],
            'credentials' => ['api_token' => env('PROXY_IPROYAL_RESIDENTIAL_API_TOKEN')],
            'env' => ['api_token' => 'PROXY_IPROYAL_RESIDENTIAL_API_TOKEN'],
        ],

        'webshare' => [
            'provider_slug' => 'webshare',
            'label' => 'Webshare (pre-bought plan, sub-users)',
            'enabled' => (bool) env('PROXY_WEBSHARE_ENABLED', false),
            'base_url' => env('PROXY_WEBSHARE_BASE_URL', 'https://proxy.webshare.io/api/v2'),
            'auth' => 'header:Authorization Token',
            'credentials' => ['api_token' => env('PROXY_WEBSHARE_API_TOKEN')],
            'env' => ['api_token' => 'PROXY_WEBSHARE_API_TOKEN'],
        ],

        'decodo' => [
            'provider_slug' => 'decodo',
            'label' => 'Decodo (traffic, sub-users). Auth header to be confirmed in the docs',
            'enabled' => (bool) env('PROXY_DECODO_ENABLED', false),
            'base_url' => env('PROXY_DECODO_BASE_URL', 'https://api.decodo.com/v1'),
            'auth' => 'unverified',
            'credentials' => [
                'api_key' => env('PROXY_DECODO_API_KEY'),
                'user_id' => env('PROXY_DECODO_USER_ID'),
            ],
            'env' => [
                'api_key' => 'PROXY_DECODO_API_KEY',
                'user_id' => 'PROXY_DECODO_USER_ID',
            ],
        ],

        'oxylabs_residential' => [
            'provider_slug' => 'oxylabs',
            'label' => 'Oxylabs residential public API (traffic, sub-users)',
            'enabled' => (bool) env('PROXY_OXYLABS_ENABLED', false),
            'base_url' => env('PROXY_OXYLABS_BASE_URL', 'https://residential-api.oxylabs.io/v2'),
            'auth' => 'login',
            'credentials' => [
                'username' => env('PROXY_OXYLABS_USERNAME'),
                'password' => env('PROXY_OXYLABS_PASSWORD'),
            ],
            'env' => [
                'username' => 'PROXY_OXYLABS_USERNAME',
                'password' => 'PROXY_OXYLABS_PASSWORD',
            ],
        ],

        'brightdata_reseller' => [
            'provider_slug' => 'brightdata',
            'label' => 'Bright Data reseller/affiliate API (needs partner agreement)',
            'enabled' => (bool) env('PROXY_BRIGHTDATA_ENABLED', false),
            'base_url' => env('PROXY_BRIGHTDATA_BASE_URL', 'https://api.brightdata.com'),
            'auth' => 'bearer',
            'credentials' => [
                'api_key' => env('PROXY_BRIGHTDATA_API_KEY'),
                'partner_code' => env('PROXY_BRIGHTDATA_PARTNER_CODE'),
            ],
            'env' => [
                'api_key' => 'PROXY_BRIGHTDATA_API_KEY',
                'partner_code' => 'PROXY_BRIGHTDATA_PARTNER_CODE',
            ],
        ],

        'dataimpulse_reseller' => [
            'provider_slug' => 'dataimpulse',
            'label' => 'DataImpulse reseller API (auth and URL unverified)',
            'enabled' => (bool) env('PROXY_DATAIMPULSE_ENABLED', false),
            'base_url' => env('PROXY_DATAIMPULSE_BASE_URL'),
            'auth' => 'unverified',
            'credentials' => ['api_key' => env('PROXY_DATAIMPULSE_API_KEY')],
            'env' => ['api_key' => 'PROXY_DATAIMPULSE_API_KEY'],
        ],
    ],
];
