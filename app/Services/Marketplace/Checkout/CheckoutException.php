<?php

namespace App\Services\Marketplace\Checkout;

use RuntimeException;

/** Carries a message that is safe to show to the buyer. */
final class CheckoutException extends RuntimeException
{
    public static function closed(): self
    {
        return new self(__('Ordering is not open yet.'));
    }

    public static function unavailable(): self
    {
        return new self(__('This listing is no longer available.'));
    }

    public static function verifyEmail(): self
    {
        return new self(__('Please verify your email address before ordering.'));
    }

    public static function ownListing(): self
    {
        return new self(__('You cannot order your own listing.'));
    }

    public static function variantInvalid(): self
    {
        return new self(__('Please choose a valid option.'));
    }

    public static function quantity(int $min, int $max): self
    {
        return new self(__('Choose a quantity between :min and :max.', ['min' => $min, 'max' => $max]));
    }

    public static function outOfStock(): self
    {
        return new self(__('Not enough stock for that quantity.'));
    }

    public static function priceChanged(): self
    {
        return new self(__('The price changed while you were checking out. Please review the new total.'));
    }

    public static function tooMany(int $seconds): self
    {
        return new self(__('Too many attempts. Please wait :s seconds and try again.', ['s' => $seconds]));
    }

    public static function invalid(): self
    {
        return new self(__('This order request is not valid. Please reopen the checkout.'));
    }

    public static function taxUnsupported(): self
    {
        return new self(__('Tax calculation is not available for the marketplace yet.'));
    }

    public static function insufficientFunds(): self
    {
        return new self(__('Your available wallet balance is not enough to pay for this order.'));
    }

    public static function currencyUnavailable(): self
    {
        return new self(__('Wallet checkout is not available for this currency.'));
    }

    public static function notPayable(): self
    {
        return new self(__('This order is no longer available for payment.'));
    }

    public static function notCompletable(): self
    {
        return new self(__('This order cannot be completed in its current state.'));
    }

    public static function notDeliverable(): self
    {
        return new self(__('This order cannot be marked as delivered in its current state.'));
    }

    public static function notRefundable(): self
    {
        return new self(__('This order is no longer eligible for a full wallet refund.'));
    }
}
