<?php

namespace App\Enums;

enum P2pOrderStatus: string
{
    case AwaitingCrypto = 'awaiting_crypto';
    case CryptoSent = 'crypto_sent';
    case Completed = 'completed';
    case PartiallySettled = 'partially_settled';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingCrypto => __('Waiting for crypto'),
            self::CryptoSent => __('Crypto sent'),
            self::Completed => __('Completed'),
            self::PartiallySettled => __('Partially settled'),
            self::Refunded => __('Refunded'),
            self::Cancelled => __('Cancelled'),
            self::Expired => __('Expired'),
            self::Disputed => __('In dispute'),
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::PartiallySettled,
            self::Refunded,
            self::Cancelled,
            self::Expired,
        ], true);
    }

    public function allowedNext(): array
    {
        return match ($this) {
            self::AwaitingCrypto => [self::CryptoSent, self::Cancelled, self::Expired, self::Disputed],
            self::CryptoSent => [self::Completed, self::Disputed, self::Cancelled, self::Expired],
            self::Disputed => [self::Completed, self::PartiallySettled, self::Refunded],
            self::Completed, self::PartiallySettled, self::Refunded, self::Cancelled, self::Expired => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [
            self::AwaitingCrypto->value,
            self::CryptoSent->value,
            self::Disputed->value,
        ];
    }
    //
}
