<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum SellerReportReason: string
{
    use EnumHelpers;

    case MisleadingListing = 'misleading_listing';
    case NonDelivery = 'non_delivery';
    case PaymentOrSettlement = 'payment_or_settlement';
    case ItemNotAsDescribed = 'item_not_as_described';
    case FraudOrScam = 'fraud_or_scam';
    case CounterfeitOrProhibited = 'counterfeit_or_prohibited';
    case HarassmentOrThreats = 'harassment_or_threats';
    case OffPlatformTrading = 'off_platform_trading';
    case PrivacyViolation = 'privacy_violation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::MisleadingListing => __('Misleading listing or offer'),
            self::NonDelivery => __('Item or agreed transfer not delivered'),
            self::PaymentOrSettlement => __('Payment, refund, or settlement issue'),
            self::ItemNotAsDescribed => __('Not as described or agreed'),
            self::FraudOrScam => __('Suspected fraud or scam'),
            self::CounterfeitOrProhibited => __('Counterfeit or prohibited goods/activity'),
            self::HarassmentOrThreats => __('Harassment, threats, or coercion'),
            self::OffPlatformTrading => __('Pressure to trade outside Greenland'),
            self::PrivacyViolation => __('Privacy or personal information misuse'),
            self::Other => __('Other concern'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MisleadingListing => __('The listing, offer, price, terms, or seller claims appear inaccurate or deceptive.'),
            self::NonDelivery => __('The digital item, crypto, or gift card was not delivered after payment or agreement.'),
            self::PaymentOrSettlement => __('Payment, refund, transfer, or settlement terms were not followed.'),
            self::ItemNotAsDescribed => __('The item, crypto, or gift card did not match what the seller promised.'),
            self::FraudOrScam => __('The seller may be attempting fraud, taking payment without intent to fulfill, or manipulating a trade.'),
            self::CounterfeitOrProhibited => __('The listing involves counterfeit, stolen, restricted, or otherwise prohibited goods or activity.'),
            self::HarassmentOrThreats => __('The seller used abusive, threatening, discriminatory, or coercive language.'),
            self::OffPlatformTrading => __('The seller pressured you to pay, communicate, or complete a trade outside Greenland.'),
            self::PrivacyViolation => __('The seller exposed, requested, or misused your private or account information.'),
            self::Other => __('Another concern not covered above. Describe it below.'),
        };
    }
}
