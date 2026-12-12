<?php

namespace App\Support\Money;

use InvalidArgumentException;
use OverflowException;

/**
 * Immutable money amount stored as an integer number of minor units. Never a float.
 */
final readonly class Money
{
    public const MAX_DECIMALS = 8;

    public function __construct(
        public int $minor,
        public string $currency,
        public int $decimals = 2,
        public ?string $symbol = null,
    ) {
        if (! preg_match('/^[A-Z0-9]{2,10}$/', $currency)) {
            throw new InvalidArgumentException("Invalid currency code [{$currency}].");
        }

        if ($decimals < 0 || $decimals > self::MAX_DECIMALS) {
            throw new InvalidArgumentException("Unsupported number of decimal places [{$decimals}].");
        }
    }

    /**
     * Parse a DECIMAL string such as "1245.50". Extra precision is rounded half away from zero.
     */
    public static function fromDecimal(string $amount, string $currency, int $decimals = 2, ?string $symbol = null): self
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', trim($amount), $parts)) {
            throw new InvalidArgumentException("Invalid decimal amount [{$amount}].");
        }

        $fraction = str_pad($parts[3] ?? '', $decimals + 1, '0');
        $digits = ltrim($parts[2].substr($fraction, 0, $decimals), '0');

        if (strlen($digits) > 18) {
            throw new OverflowException("Amount [{$amount}] is too large.");
        }

        $minor = (int) ($digits === '' ? '0' : $digits);

        if ((int) $fraction[$decimals] >= 5) {
            $minor++;
        }

        return new self($parts[1] === '-' ? -$minor : $minor, $currency, $decimals, $symbol);
    }

    public static function zero(string $currency, int $decimals = 2, ?string $symbol = null): self
    {
        return new self(0, $currency, $decimals, $symbol);
    }

    public function plus(self $other): self
    {
        $this->assertComparable($other);

        return new self($this->minor + $other->minor, $this->currency, $this->decimals, $this->symbol);
    }

    public function minus(self $other): self
    {
        $this->assertComparable($other);

        return new self($this->minor - $other->minor, $this->currency, $this->decimals, $this->symbol);
    }

    public function abs(): self
    {
        return new self(abs($this->minor), $this->currency, $this->decimals, $this->symbol);
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isPositive(): bool
    {
        return $this->minor > 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    /** "$1,245.50", or "USD 1,245.50" when no symbol is known. Negative amounts get a leading minus. */
    public function format(): string
    {
        $digits = str_pad((string) abs($this->minor), $this->decimals + 1, '0', STR_PAD_LEFT);
        $whole = $this->decimals > 0 ? substr($digits, 0, -$this->decimals) : $digits;
        $fraction = $this->decimals > 0 ? substr($digits, -$this->decimals) : '';

        $whole = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
        $number = $fraction === '' ? $whole : $whole.'.'.$fraction;
        $prefix = $this->symbol !== null && $this->symbol !== '' ? $this->symbol : $this->currency."\u{00A0}";

        return ($this->minor < 0 ? '−' : '').$prefix.$number;
    }

    private function assertComparable(self $other): void
    {
        if ($other->currency !== $this->currency || $other->decimals !== $this->decimals) {
            throw new InvalidArgumentException("Cannot combine {$this->currency} with {$other->currency}.");
        }
    }
}