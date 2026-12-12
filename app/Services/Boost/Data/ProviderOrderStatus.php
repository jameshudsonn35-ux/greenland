<?php

namespace App\Services\Boost\Data;

final readonly class ProviderOrderStatus
{
    public function __construct(
        public ProviderPhase $phase,
        public string $raw,
        public ?string $charge,
        public ?int $startCount,
        public ?int $remains,
        public ?string $currency,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $raw = is_scalar($data['status'] ?? null) ? mb_substr(trim((string) $data['status']), 0, 40) : '';
        $int = fn (mixed $v): ?int => is_scalar($v) && filter_var($v, FILTER_VALIDATE_INT) !== false ? (int) $v : null;

        return new self(
            phase: ProviderPhase::fromRaw($raw),
            raw: $raw,
            charge: is_scalar($data['charge'] ?? null) && is_numeric($data['charge']) ? (string) $data['charge'] : null,
            startCount: $int($data['start_count'] ?? null),
            remains: $int($data['remains'] ?? null),
            currency: is_string($data['currency'] ?? null) && preg_match('/^[A-Za-z]{3,10}$/', $data['currency']) === 1 ? strtoupper($data['currency']) : null,
        );
    }
}