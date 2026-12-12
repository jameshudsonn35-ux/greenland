<?php

return [
    'checkout_enabled' => false,
    'provider_slug' => env('DOMAIN_PROVIDER_SLUG'),
    'http_timeout_seconds' => (int) env('DOMAIN_HTTP_TIMEOUT_SECONDS', 20),
    'providers' => [
        'opensrs' => [
            'endpoint' => env('DOMAIN_OPENSRS_API_URL', 'https://rr-n1-tor.opensrs.net:55443'),
        ],
    ],
    'popular' => [
        ['tld' => 'com', 'price' => null],
        ['tld' => 'net', 'price' => null],
        ['tld' => 'org', 'price' => null],
        ['tld' => 'ng', 'price' => null],
        ['tld' => 'com.ng', 'price' => null],
        ['tld' => 'ai', 'price' => null],
        ['tld' => 'io', 'price' => null],
    ],
    'copy' => [
        'page' => [
            'eyebrow' => 'Domain names',
            'title' => 'Find the name your business deserves',
            'description' => 'Search a domain, review the name and ownership terms, then continue with identity verification and a secure checkout.',
            'how_it_works_button' => 'How it works',
        ],
        'how_it_works' => [
            'title' => 'How domain registration works',
            'intro' => 'A clear process keeps availability, ownership and renewal terms visible before you place an order.',
            'steps' => [
                ['title' => 'Search a name', 'description' => 'Enter the name and extension you want, or search several popular extensions together.'],
                ['title' => 'Check availability', 'description' => 'Availability is confirmed by the connected registrar before registration. A search result is not ownership.'],
                ['title' => 'Verify ownership', 'description' => 'Complete the required identity and registrant checks before registration is submitted.'],
                ['title' => 'Register and manage', 'description' => 'Track registration, renewal, DNS and transfer status from domain orders.'],
            ],
            'note' => 'Domain availability can change before registration completes. Renewal and transfer terms should be reviewed before payment.',
        ],
        'unavailable' => [
            'title' => 'Domain registration is preparing',
            'description' => 'Search and registrant guidance are available, but live availability and registration checkout are not open yet.',
        ],
        'checkout' => [
            'title' => 'Review domain registration',
            'description' => 'Registration is held for review only after provider availability and registrant details are confirmed.',
        ],
    ],
];
