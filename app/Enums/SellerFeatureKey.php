<?php

namespace App\Enums;

enum SellerFeatureKey: string
{
    case SocialListings = 'social_listings';
    case GiftCardListings = 'gift_card_listings';
    case P2pListings = 'p2p_listings';
    case PremiumSubscriptions = 'premium_subscriptions';
    case TempNumberListings = 'temporary_number_listings';
    case ActiveListings = 'active_listings';
    case OrderChat = 'order_chat';
    case MarketplaceReviews = 'marketplace_reviews';
    case FeaturedPlacement = 'featured_placement';
    case StoriesPerMonth = 'stories_per_month';
}
