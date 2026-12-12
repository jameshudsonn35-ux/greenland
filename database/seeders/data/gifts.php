<?php

/*
|--------------------------------------------------------------------------
| Physical gift catalogue
|--------------------------------------------------------------------------
| Run with: php artisan db:seed --class=GiftCatalogSeeder --no-interaction
|
| Prices are decimal strings in the selected currency. Gift images are real
| files relative to storage/app/public/gifts (the public/storage/gifts link).
| An omitted stock value means unlimited stock. Omitted countries means every
| country that is active and enabled for checkout.
*/

return [
    'currency' => 'USD',
    'categories' => [
        [
            'name' => 'Flowers',
            'slug' => 'flowers',
            'description' => 'Fresh bouquets and thoughtful floral arrangements.',
            'featured' => true,
            'active' => true,
            'gifts' => [
                [
                    'name' => 'Sunflower Joy Bouquet',
                    'slug' => 'sunflower-joy-bouquet',
                    'sku' => 'FLOWER-SUNFLOWER-001',
                    'price' => '38.00',
                    'short' => 'Bright sunflowers to make any day better.',
                    'description' => 'A cheerful sunflower bouquet, arranged by a local florist and presented in a glass vase.',
                    'image' => 'flower.png',
                    'gallery' => [
                        [
                            'image' => 'gallery/flower.jpg',
                            'alt' => 'Sunflower arrangement in a glass vase.',
                        ],
                    ],
                    'badge' => 'new',
                    'featured' => true,
                    'active' => true,
                    'countries' => null,
                    'max' => 10,
                    'delivery_fee' => '6.00',
                    'fee_per' => 'order',
                    'days' => [1, 3],
                    'options' => [
                        [
                            'name' => 'Size',
                            'type' => 'buttons',
                            'required' => true,
                            'values' => [
                                ['label' => 'Standard · 8 stems', 'delta' => '0.00', 'default' => true],
                                ['label' => 'Deluxe · 15 stems', 'delta' => '22.00'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
];
