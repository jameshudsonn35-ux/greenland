<?php

return [
    'capability' => 'social_engagement',
    'layout' => env('BOOST_LAYOUT', 'layouts::app'),

    'timeout' => 20,
    'connect_timeout' => 5,
    'read_attempts' => 3,
    'max_status_batch' => 100,

    'copy' => [
        'page' => [
            'eyebrow' => 'Social media boosting',
            'title' => 'Boost your social presence',
            'description' => 'Choose an engagement service for a public profile or post, then review the quantity and cost before placing your request.',
            'how_it_works_button' => 'How it works',
            'my_orders_button' => 'My orders',
        ],
        'how_it_works' => [
            'title' => 'How social media boosting works',
            'intro' => 'Choose a service that fits your platform and the public content you want to promote.',
            'steps' => [
                [
                    'title' => 'Choose a platform and service',
                    'description' => 'Select a platform, engagement type and available service. Each service shows its quantity limits and delivery estimate.',
                ],
                [
                    'title' => 'Add a public link and quantity',
                    'description' => 'Provide a link to the profile or post and choose a quantity within the service limits. We never need your password.',
                ],
                [
                    'title' => 'Review the quote and place your order',
                    'description' => 'Check the service, quantity and total before confirming. The full amount is held, and only the delivered portion is charged.',
                ],
                [
                    'title' => 'Track your order',
                    'description' => 'Follow progress in My orders. If we cannot deliver the full amount, the undelivered portion is returned to your wallet.',
                ],
            ],
            'safety_title' => 'Keep your account safe',
            'safety' => 'Only use public links and follow the selected platform’s rules. Never share passwords, login codes or session details. Results are not guaranteed to look organic.',
            'close' => 'Got it',
        ],
    ],

    'notice' => 'Only order services that follow the platform’s rules. Results are not guaranteed to look organic. We never ask for your password.',

    'images' => ['dir' => 'images/social', 'extensions' => ['png', 'svg', 'webp', 'jpg', 'jpeg']],

    // Credentials resolve from provider_accounts.credential_refs; keep only public settings here.
    'providers' => [
        'justanotherpanel' => [
            'environment' => env('BOOST_JAP_ENVIRONMENT', 'production'),
            'currency' => env('BOOST_JAP_CURRENCY', 'USD'),
            'features' => ['refill' => true, 'cancel' => true, 'batch_status' => true],
        ],
    ],

    'limits' => [
        'orders_per_minute' => 5,
        'max_open_orders' => 10,
        'max_quantity' => 10000000,
        'max_refills' => 3,
        'refill_cooldown_hours' => 24,
        'max_age_hours' => 72,
        'failover_attempts' => 3,
        'ambiguous_after_minutes' => 5,
        'unrecognised_polls' => 5,
    ],

    // Poll faster while an order is young. Every rule: orders up to age_minutes old are polled every every_seconds.
    'poll' => [
        ['age_minutes' => 10, 'every_seconds' => 60],
        ['age_minutes' => 120, 'every_seconds' => 300],
        ['age_minutes' => PHP_INT_MAX, 'every_seconds' => 1800],
    ],

    // Allowed link hosts per platform code. A link must point at one of these (or a subdomain).
    'hosts' => [
        'instagram' => ['instagram.com'],
        'tiktok' => ['tiktok.com'],
        'youtube' => ['youtube.com', 'youtu.be'],
        'facebook' => ['facebook.com', 'fb.watch', 'fb.me'],
        'x' => ['x.com', 'twitter.com'],
        'telegram' => ['t.me', 'telegram.me'],
        'linkedin' => ['linkedin.com', 'lnkd.in'],
        'snapchat' => ['snapchat.com'],
        'pinterest' => ['pinterest.com', 'pin.it'],
        'twitch' => ['twitch.tv'],
    ],
];