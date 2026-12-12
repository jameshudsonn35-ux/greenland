<?php

namespace App\Exceptions;

use RuntimeException;

final class P2pTradeException extends RuntimeException
{
    public static function tradingClosed(): self
    {
        return new self(__('P2P trading is not available right now.'));
    }

    public static function unavailable(): self
    {
        return new self(__('This offer is no longer available.'));
    }

    public static function ownOffer(): self
    {
        return new self(__('You cannot place an order on your own offer.'));
    }

    public static function invalidRequest(): self
    {
        return new self(__('This order request is not valid. Please review the offer and try again.'));
    }

    public static function invalidAmount(): self
    {
        return new self(__('Enter an amount using the precision shown for this currency or asset.'));
    }

    public static function amountOutsideLimits(): self
    {
        return new self(__('The amount is outside this offer\'s limits.'));
    }

    public static function insufficientInventory(): self
    {
        return new self(__('There is not enough crypto available for this order.'));
    }

    public static function invalidAddress(): self
    {
        return new self(__('Enter a valid receiving address for the selected network.'));
    }

    public static function verifiedBuyerRequired(): self
    {
        return new self(__('This offer is available only to identity-verified buyers.'));
    }

    public static function notAuthorized(): self
    {
        return new self(__('You are not allowed to perform this action.'));
    }

    public static function paidSubscriptionRequired(): self
    {
        return new self(__('An active paid seller plan with P2P listing access is required to publish or resume offers.'));
    }

    public static function invalidState(): self
    {
        return new self(__('This order is no longer available for that action.'));
    }

    public static function idempotencyConflict(): self
    {
        return new self(__('This order request key has already been used for a different request.'));
    }
}
