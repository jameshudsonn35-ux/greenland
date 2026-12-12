<?php

namespace App\Services\Boost;

use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use InvalidArgumentException;

final class BoostPricing
{
    /** Price per single unit = provider cost per $perUnits plus margin, rounded UP so it never falls below cost. */
    public static function unitPrice(string $cost, int $perUnits, string $marginPercent): string
    {
        if (preg_match('/^10*$/', (string) $perUnits) !== 1) {
            throw new InvalidArgumentException('cost_per_units must be a power of ten.');
        }

        $raw = MoneyMath::decimal($cost)
            ->multipliedBy(MoneyMath::decimal('100')->plus(MoneyMath::decimal($marginPercent)))
            ->dividedByExact(BigDecimal::of('100')->multipliedBy($perUnits));

        return (string) MoneyMath::round($raw, 8, 'up');
    }

    public static function belowCost(string $unitPrice, string $cost, int $perUnits): bool
    {
        return MoneyMath::decimal($unitPrice)->multipliedBy(max(1, $perUnits))->isLessThan(MoneyMath::decimal($cost));
    }

    public static function per1000(string $unitPrice, string $currency): string
    {
        return MoneyFormatter::format(MoneyMath::decimal($unitPrice)->multipliedBy(1000), $currency);
    }

    /**
     * Charge in proportion to what was delivered. The charge rounds down and the refund up, so the customer never overpays.
     *
     * @return array{charge: string, refund: string}
     */
    public static function split(string $total, int $delivered, int $quantity, int $scale): array
    {
        if ($quantity < 1 || $delivered < 0 || $delivered > $quantity) {
            throw new InvalidArgumentException('Invalid delivery figures.');
        }

        $minor = MoneyMath::decimal($total)->multipliedBy(BigDecimal::of('1'.str_repeat('0', $scale)))->toBigInteger();
        $charge = $minor->multipliedBy($delivered)->quotient($quantity);

        return [
            'charge' => (string) BigDecimal::ofUnscaledValue($charge, $scale),
            'refund' => (string) BigDecimal::ofUnscaledValue($minor->minus($charge), $scale),
        ];
    }
}