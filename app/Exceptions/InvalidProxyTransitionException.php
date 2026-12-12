<?php

namespace App\Exceptions;

use App\Models\ProxyOrder;
use RuntimeException;

final class InvalidProxyTransitionException extends RuntimeException
{
    public static function forOrder(ProxyOrder $order, string $from, string $to): self
    {
        return new self(sprintf('Invalid transition for proxy order #%s: %s -> %s.', (string) $order->getKey(), $from, $to));
    }
}