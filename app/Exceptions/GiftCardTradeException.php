<?php

namespace App\Exceptions;

use RuntimeException;

final class GiftCardTradeException extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function paidSubscriptionRequired(): self
    {
        return new self(__('An active paid seller subscription with gift-card listing access is required.'));
    }

    public static function sellerVerificationRequired(): self
    {
        return new self(__('Complete identity verification before listing gift cards.'));
    }

    public static function unavailable(): self
    {
        return new self(__('This gift-card offer is no longer available.'));
    }

    public static function ownOffer(): self
    {
        return new self(__('You cannot place an order on your own offer.'));
    }

    public static function invalidAmount(): self
    {
        return new self(__('Enter a valid amount within this offer’s limits.'));
    }

    public static function invalidState(): self
    {
        return new self(__('This gift-card order can no longer be changed.'));
    }

    public static function idempotencyConflict(): self
    {
        return new self(__('This purchase request was already used for a different order.'));
    }

    public static function verifiedBuyerRequired(): self
    {
        return new self(__('This seller only accepts identity-verified buyers.'));
    }

    public static function paymentUnavailable(): self
    {
        return new self(__('Gift-card checkout is temporarily unavailable.'));
    }

    public static function checkoutFailed(string $message): self
    {
        return new self($message);
    }

    public static function emailVerificationRequired(): self
    {
        return new self(__('Verify your email address before placing an order.'));
    }

    public static function deliveryRequired(): self
    {
        return new self(__('Provide at least one gift-card code or delivery instruction.'));
    }
}
