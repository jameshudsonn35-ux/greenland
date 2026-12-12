<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum TicketCategory: string
{
    use EnumHelpers;

    case Account = 'account';
    case SellerVerification = 'seller_verification';
    case WalletPayments = 'wallet_payments';
    case OrdersDelivery = 'orders_delivery';
    case SocialMarketing = 'social_marketing';
    case TemporaryNumbers = 'temporary_numbers';
    case Proxies = 'proxies';
    case MobileDataEsim = 'mobile_data_esim';
    case DigitalGifts = 'digital_gifts';
    case Subscriptions = 'subscriptions';
    case DomainsWebsites = 'domains_websites';
    case WebsiteServices = 'website_services';
    case DigitalProducts = 'digital_products';
    case FreelanceMarketplace = 'freelance_marketplace';
    case P2pMarketplace = 'p2p_marketplace';
    case Security = 'security';
    case Technical = 'technical';
    case Other = 'other';

    // Keep existing ticket values castable, but don't offer them for new requests.
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case Investment = 'investment';
    case Trading = 'trading';
    case Kyc = 'kyc';

    /** @return list<self> */
    public static function selectableCases(): array
    {
        return [
            self::Account,
            self::SellerVerification,
            self::WalletPayments,
            self::OrdersDelivery,
            self::SocialMarketing,
            self::TemporaryNumbers,
            self::Proxies,
            self::MobileDataEsim,
            self::DigitalGifts,
            self::Subscriptions,
            self::DomainsWebsites,
            self::WebsiteServices,
            self::DigitalProducts,
            self::FreelanceMarketplace,
            self::P2pMarketplace,
            self::Security,
            self::Technical,
            self::Other,
        ];
    }

    /** @return list<string> */
    public static function selectableValues(): array
    {
        return array_map(
            static fn (self $category): string => $category->value,
            self::selectableCases(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Account => 'Account & access',
            self::SellerVerification, self::Kyc => 'Seller onboarding & verification',
            self::WalletPayments => 'Wallet & payments',
            self::OrdersDelivery => 'Orders & delivery',
            self::SocialMarketing => 'Social media marketing & engagement',
            self::TemporaryNumbers => 'Temporary numbers & SMS',
            self::Proxies => 'Proxies',
            self::MobileDataEsim => 'Mobile data & eSIM',
            self::DigitalGifts => 'Digital gifts & gift cards',
            self::Subscriptions => 'Authorized subscriptions',
            self::DomainsWebsites => 'Domains & websites',
            self::WebsiteServices => 'Website templates & custom builds',
            self::DigitalProducts => 'Digital products',
            self::FreelanceMarketplace => 'Freelance marketplace',
            self::P2pMarketplace => 'P2P marketplace',
            self::Security => 'Security',
            self::Technical => 'Technical issue',
            self::Other => 'Other',
            self::Deposit => 'Deposit',
            self::Withdrawal => 'Withdrawal',
            self::Investment => 'Investment',
            self::Trading => 'Trading',
        };
    }
}
