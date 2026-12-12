<?php

use App\Enums\SellerFeatureKey;
use Tests\TestCase;

uses(TestCase::class);

it('defines seller marketplace feature keys', function () {
    expect(SellerFeatureKey::P2pListings->value)->toBe('p2p_listings')
        ->and(SellerFeatureKey::GiftCardListings->value)->toBe('gift_card_listings')
        ->and(SellerFeatureKey::SocialListings->value)->toBe('social_listings')
        ->and(SellerFeatureKey::OrderChat->value)->toBe('order_chat');
});
