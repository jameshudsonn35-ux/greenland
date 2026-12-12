<?php

use App\Support\Marketplace\Listing;
use Illuminate\Support\Facades\Blade;

it('renders the View control as a listing detail link', function (): void {
    $listing = new Listing(
        id: 1,
        slug: 'example-listing',
        title: 'Example listing',
        summary: null,
        description: null,
        terms: null,
        platform: null,
        fulfillmentMode: 'manual',
        deliveryEstimate: null,
        price: '10.00',
        priceLabel: '$10.00',
        compareAtLabel: null,
        discountPercent: null,
        currency: 'USD',
        stock: null,
        featured: false,
        badge: null,
        rating: 0.0,
        reviews: 0,
        sales: 0,
        sellerId: null,
        sellerName: null,
        categoryId: 1,
        categoryName: 'Templates',
        categorySlug: 'templates',
        imageUrl: null,
        imageAlt: null,
        minQuantity: 1,
        maxQuantity: null,
    );

    $html = Blade::render('<x-marketplace.listing-card :listing="$listing" />', ['listing' => $listing]);
    preg_match('/<a href="([^"]*)"[^>]*>\s*View\s*<\/a>/', $html, $matches);

    expect($matches[1] ?? null)->toBe(route('marketplace.show', ['slug' => $listing->slug]));
});
