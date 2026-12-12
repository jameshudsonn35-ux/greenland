<?php

return [
    'disk' => env('MARKETPLACE_MEDIA_DISK', 'public'),
 
    'layouts' => [
        'guest' => 'layouts::public',
        'member' => 'layouts::app',
    ],

    'sorts' => [
        'recommended' => 'Recommended',
        'newest' => 'Newest',
        'selling' => 'Best selling',
        'rated' => 'Highest rated',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ],

    'search' => ['max_length' => 60, 'max_terms' => 5],
    'per_page' => ['min' => 6, 'max' => 48],
    'hard_max_quantity' => 500,
];