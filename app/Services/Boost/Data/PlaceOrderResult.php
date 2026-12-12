<?php

namespace App\Services\Boost\Data;

final readonly class PlaceOrderResult
{
    private function __construct(public PlaceOutcome $outcome, public ?string $providerOrderId, public ?string $message) {}

    public static function accepted(string $providerOrderId): self
    {
        return new self(PlaceOutcome::Accepted, $providerOrderId, null);
    }

    public static function rejected(string $message): self
    {
        return new self(PlaceOutcome::Rejected, null, $message);
    }

    public static function ambiguous(string $message): self
    {
        return new self(PlaceOutcome::Ambiguous, null, $message);
    }
}