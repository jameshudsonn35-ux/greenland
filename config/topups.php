<?php

return [
    'checkout_enabled' => false,
    'orders_per_page' => 6,
    'copy' => [
        'title' => 'Airtime & data top-up',
        'intro' => 'Top up a mobile number with airtime or a data bundle, with the amount shown before confirmation.',
        'unavailable_title' => 'Top-ups are not available yet',
        'unavailable_message' => 'We are preparing verified provider connections and country coverage. No top-up payment can be made while this service is unavailable.',
        'send_description' => 'Choose a country, verify the number, then review the network and offer before payment.',
        'coverage_empty_description' => 'We will show only countries and offers backed by an enabled, verified provider integration.',
        'how_it_works_title' => 'How airtime and data top-ups work',
        'how_it_works_description' => 'A few checks help make sure a future top-up reaches the right number.',
        'steps' => [
            [
                'title' => 'Choose the destination',
                'description' => 'Select the recipient country and enter their mobile number.',
            ],
            [
                'title' => 'Choose the network and offer',
                'description' => 'Select airtime or a data bundle available for that country and network.',
            ],
            [
                'title' => 'Review before payment',
                'description' => 'Check the number, network, amount received and total charged before confirming.',
            ],
        ],
        'safety_note' => 'Always verify the recipient number and network. A completed mobile top-up may not be reversible. No payment is taken while this service is unavailable.',
        'privacy_note' => 'Provider credentials stay on the server. Your full recipient number is never shown in order history.',
        'orders_description' => 'Track the status and amount of your recent mobile top-ups.',
        'orders_empty_description' => 'Your completed and in-progress top-ups will appear here.',
    ],
];
