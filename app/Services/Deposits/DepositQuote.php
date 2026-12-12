<?php

namespace App\Services\Deposits;

use App\Models\PaymentGateway;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;

final readonly class DepositQuote
{
    public function __construct(
        public PaymentGateway $gateway,
        public string $currency,
        public int $decimals,
        public string $amount,
        public string $fee,
        public string $total,
        public ?string $processingTime,
        public string $walletCurrency,
        public string $walletCredit,
        public string $rate,
        public ?int $fxProviderId,
        public ?CarbonInterface $rateObservedAt,
    ) {}

    /** @return array<string, mixed> labels for the page. Never includes the gateway config. */
    public function toArray(): array
    {
        $fmt = fn (string $v) => MoneyFormatter::format(MoneyMath::normalize($v), $this->currency);
        $exchangeRate = $this->currency === $this->walletCurrency
            ? null
            : MoneyFormatter::format('1', $this->walletCurrency).' = '.MoneyFormatter::format($this->rate, $this->currency);

        return [
            'credit' => MoneyFormatter::format($this->walletCredit, $this->walletCurrency),
            'credit_currency' => $this->walletCurrency,
            'fee' => $fmt($this->fee),
            'fee_is_zero' => BigDecimal::of($this->fee)->isZero(),
            'total' => $fmt($this->total),
            'processing_time' => $this->processingTime,
            'exchange_rate' => $exchangeRate,
            'rate_observed_at' => $this->rateObservedAt?->toIso8601String(),
        ];
    }
}
