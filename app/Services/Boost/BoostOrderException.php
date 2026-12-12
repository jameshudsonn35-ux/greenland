<?php

namespace App\Services\Boost;

use RuntimeException;

/** Carries a message that is safe to show to the buyer. */
final class BoostOrderException extends RuntimeException
{
    public static function message(string $text): self
    {
        return new self($text);
    }

    public static function unavailable(): self
    {
        return new self(__('This service is not available right now.'));
    }

    public static function verifyEmail(): self
    {
        return new self(__('Please verify your email address before ordering.'));
    }

    public static function quantity(int $min, int $max): self
    {
        return new self(__('Choose a quantity between :min and :max.', ['min' => number_format($min), 'max' => number_format($max)]));
    }

    public static function tooSmall(): self
    {
        return new self(__('That quantity is too small to order.'));
    }

    public static function priceChanged(): self
    {
        return new self(__('The price changed while you were checking out. Please review the new total.'));
    }

    public static function tooMany(int $seconds): self
    {
        return new self(__('Too many attempts. Please wait :s seconds and try again.', ['s' => $seconds]));
    }

    public static function busy(): self
    {
        return new self(__('You have several orders in progress. Please wait for some to finish.'));
    }

    public static function invalid(): self
    {
        return new self(__('This order request is not valid. Please reopen the checkout.'));
    }

    public static function failed(): self
    {
        return new self(__('We could not place this order. Please contact support before trying again.'));
    }
}