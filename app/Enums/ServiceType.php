<?php

namespace App\Enums;

enum ServiceType: string
{
    case MarketplaceListing = 'marketplace_listing';
    case SocialEngagement = 'social_engagement';
    case TemporaryNumber = 'temporary_number';
    case Proxy = 'proxy';
    case Esim = 'esim';
    case Topup = 'topup';
    case Gift = 'gift';
    case Domain = 'domain';
    case WebsiteTemplate = 'website_template';
    case WebsiteService = 'website_service';
    case DigitalProduct = 'digital_product';
    case Subscription = 'subscription';
    case Freelance = 'freelance';
    case P2p = 'p2p';
    case GiftCard = 'gift_card';
}
