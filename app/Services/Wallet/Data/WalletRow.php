<?php

namespace App\Services\Wallet\Data;

use App\Enums\WalletDirection;
use App\Enums\WalletEntryKind;
use App\Enums\WalletRowState;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;

final readonly class WalletRow
{
    /**
     * @param  Money  $amount  Always positive; direction says whether it is money in or out.
     */
    public function __construct(
        public string $id,
        public string $ref,
        public CarbonImmutable $at,
        public WalletEntryKind $kind,
        public WalletDirection $direction,
        public WalletRowState $state,
        public string $title,
        public string $note,
        public Money $amount,
        public ?Money $fee = null,
        public ?string $statusLabel = null,
    ) {}

    public function status(): string
    {
        return $this->statusLabel ?? $this->state->label();
    }

    public function isPending(): bool
    {
        return $this->state === WalletRowState::Pending;
    }

    /** Reversed or failed: shown struck through and never counted as money moved. */
    public function isVoided(): bool
    {
        return in_array($this->state, [WalletRowState::Reversed, WalletRowState::Failed], true);
    }

    public function isIncoming(): bool
    {
        return $this->direction === WalletDirection::In;
    }
}