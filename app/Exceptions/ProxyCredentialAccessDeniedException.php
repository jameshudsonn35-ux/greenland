<?php

namespace App\Exceptions;

use RuntimeException;

final class ProxyCredentialAccessDeniedException extends RuntimeException
{
    public static function notOwner(): self
    {
        return new self('These credentials do not belong to this account.');
    }

    public static function notPermitted(): self
    {
        return new self('You are not permitted to reveal proxy credentials.');
    }

    public static function orderNotUsable(): self
    {
        return new self('Credentials can only be revealed while the proxy order is active.');
    }

    public static function credentialNotUsable(): self
    {
        return new self('These credentials are no longer active.');
    }
}