<?php

namespace App\Services\Providers\Proxies\Data;

use App\Enums\ProxyProvisionOutcome;
use Carbon\CarbonImmutable;

final readonly class ProxyProvisionResult
{
    /** @param list<ProxyCredentialData> $credentials */
    public function __construct(
        public ProxyProvisionOutcome $outcome,
        public ?string $providerUserRef = null,
        public ?string $providerOrderRef = null,
        public array $credentials = [],
        public ?string $providerCost = null,
        public ?string $providerCurrency = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?string $rawStatus = null,
        public ?string $errorCode = null,
    ) {}

    /** @param list<ProxyCredentialData> $credentials */
    public static function allocated(
        array $credentials,
        ?string $providerUserRef = null,
        ?string $providerOrderRef = null,
        ?string $providerCost = null,
        ?string $providerCurrency = null,
        ?CarbonImmutable $expiresAt = null,
        ?string $rawStatus = null,
    ): self {
        return new self(ProxyProvisionOutcome::Allocated, $providerUserRef, $providerOrderRef, $credentials, $providerCost, $providerCurrency, $expiresAt, $rawStatus);
    }

    /** For definitive failures: no stock, insufficient provider balance, rejected. */
    public static function failed(ProxyProvisionOutcome $outcome, string $errorCode, ?string $rawStatus = null): self
    {
        return new self($outcome, rawStatus: $rawStatus, errorCode: $errorCode);
    }

    /** Timeout, unparseable reply, or anything where acceptance is unknown. The caller must NOT retry or fail over. */
    public static function ambiguous(string $errorCode = 'ambiguous_response'): self
    {
        return new self(ProxyProvisionOutcome::Ambiguous, errorCode: $errorCode);
    }
}