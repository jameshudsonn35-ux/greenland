<?php

namespace App\Services\Withdrawals;

use App\Models\PaymentGateway;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;

final readonly class WithdrawalQuote
{
    public function __construct(
        public PaymentGateway $gateway,
        public object $account,
        public string $currency,
        public int $decimals,
        public string $amount,
        public string $fee,
        public string $net,
        public string $available,
        public ?string $usdValue,
    ) {}

    /** @return array<string, string|bool> labels for the page. Never includes account details beyond the mask. */
    public function toArray(): array
    {
        $fmt = fn (string $v) => MoneyFormatter::format(MoneyMath::normalize($v), $this->currency);

        return [
            'amount' => $fmt($this->amount),
            'fee' => $fmt($this->fee),
            'fee_is_zero' => (float) $this->fee === 0.0,
            'net' => $fmt($this->net),
            'remaining' => $fmt((string) \Brick\Math\BigDecimal::of($this->available)->minus($this->amount)),
            'account' => (string) $this->account->masked_display,
        ];
    }
}