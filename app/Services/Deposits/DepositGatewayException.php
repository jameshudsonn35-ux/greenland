<?php

namespace App\Services\Deposits;

use RuntimeException;

final class DepositGatewayException extends RuntimeException
{
    public const REJECTED = 'rejected';

    public const AMBIGUOUS = 'ambiguous';

    public const SIGNATURE = 'signature';

    public const CONFIG = 'config';

    private function __construct(string $message, public readonly string $kind)
    {
        parent::__construct($message);
    }

    public static function rejected(string $message): self
    {
        return new self($message, self::REJECTED);
    }

    public static function ambiguous(string $message): self
    {
        return new self($message, self::AMBIGUOUS);
    }

    public static function signature(string $message = 'Invalid webhook signature.'): self
    {
        return new self($message, self::SIGNATURE);
    }

    public static function config(string $message): self
    {
        return new self($message, self::CONFIG);
    }
}