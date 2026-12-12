<?php

namespace App\Exceptions;

use RuntimeException;

class ProxyPurchaseException extends RuntimeException
{
    public static function closed(): self
    {
        return new self(__('Proxy checkout is temporarily unavailable.'));
    }

    public static function invalid(): self
    {
        return new self(__('The proxy order details are invalid.'));
    }

    public static function unavailable(): self
    {
        return new self(__('This proxy offer is no longer available.'));
    }

    public static function priceChanged(): self
    {
        return new self(__('The offer price changed. Review the current price and try again.'));
    }

    public static function verifyEmail(): self
    {
        return new self(__('Verify your email address before ordering a proxy.'));
    }

    public static function kycRequired(): self
    {
        return new self(__('Complete identity verification before ordering this proxy.'));
    }

    public static function restricted(): self
    {
        return new self(__('This proxy offer is restricted and cannot be ordered for your account.'));
    }

    public static function tooMany(int $seconds): self
    {
        return new self(__('Please wait :seconds seconds before trying another proxy order.', ['seconds' => $seconds]));
    }
}
