<?php

namespace App\Exceptions;

use RuntimeException;

/** Messages are safe to show to the customer. */
final class NumberPurchaseException extends RuntimeException
{
    public static function closed(): self
    {
        return new self('Temporary numbers can’t be ordered right now.');
    }

    public static function verifyEmail(): self
    {
        return new self('Please verify your email address before ordering.');
    }

    public static function invalid(): self
    {
        return new self('That request wasn’t valid. Please try again.');
    }

    public static function unavailable(): self
    {
        return new self('That number isn’t available any more. Please pick another option.');
    }

    public static function restricted(): self
    {
        return new self('This combination needs a check that isn’t available yet, so it can’t be ordered.');
    }

    public static function priceChanged(): self
    {
        return new self('The price changed. Please review it and try again.');
    }

    public static function tooManyActive(int $max): self
    {
        return new self("You already have {$max} numbers in progress. Wait for one to finish first.");
    }

    public static function tooMany(int $seconds): self
    {
        return new self("You are ordering too fast. Please try again in {$seconds} seconds.");
    }
}