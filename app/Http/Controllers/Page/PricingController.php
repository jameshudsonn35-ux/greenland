<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\SellerPlan;
use App\Models\SellerPlanFeature;
use App\Models\SellerPlanPrice;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use RuntimeException;

class PricingController extends Controller
{
    public function __invoke(): View
    {
        $now = now();
        $currencyCode = (string) config('greenland.pricing_page.currency_code', 'USD');
        $plans = SellerPlan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->with([
                'features' => fn (HasMany $query) => $query->orderBy('sort_order')->orderBy('id'),
                'prices' => function (HasMany $query) use ($currencyCode, $now): void {
                    $query->where('is_active', true)
                        ->where('currency_code', $currencyCode)
                        ->where(function (Builder $effectivePrices) use ($now): void {
                            $effectivePrices->whereNull('effective_from')
                                ->orWhere('effective_from', '<=', $now);
                        })
                        ->where(function (Builder $effectivePrices) use ($now): void {
                            $effectivePrices->whereNull('effective_to')
                                ->orWhere('effective_to', '>', $now);
                        })
                        ->orderBy('billing_cycle')
                        ->orderByDesc('id');
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (SellerPlan $plan): bool => $plan->prices->contains(
                fn (SellerPlanPrice $price): bool => $price->billing_cycle === 'monthly',
            ))
            ->values();

        $currencyCodes = $plans
            ->flatMap(fn (SellerPlan $plan): Collection => $plan->prices->pluck('currency_code'))
            ->unique()
            ->values();
        $currencies = $currencyCodes->isEmpty()
            ? collect()
            : Currency::query()->whereIn('code', $currencyCodes)->get(['code', 'symbol', 'decimal_places'])->keyBy('code');

        $planCards = $plans->map(function (SellerPlan $plan) use ($currencies): array {
            $prices = $plan->prices
                ->unique('billing_cycle')
                ->keyBy('billing_cycle')
                ->map(fn (SellerPlanPrice $price): array => [
                    'formatted' => $this->formatPrice($price, $currencies),
                ]);

            return [
                'name' => $plan->name,
                'description' => $plan->description,
                'heading_id' => 'seller-plan-'.$plan->id,
                'icon' => $this->planIcon($plan->icon),
                'is_popular' => $plan->is_popular,
                'commission' => $this->formatCommissionRate((string) $plan->commission_rate),
                'prices' => $prices,
                'features' => $plan->features
                    ->map(fn (SellerPlanFeature $feature): array => $this->formatFeature($feature))
                    ->all(),
            ];
        });

        return view('pricing', [
            'page' => (array) config('greenland.pricing_page', []),
            'plans' => $planCards,
        ]);
    }

    /**
     * @param  Collection<string,Currency>  $currencies
     */
    private function formatPrice(SellerPlanPrice $price, Collection $currencies): string
    {
        $currency = $currencies->get($price->currency_code);

        if (! $currency instanceof Currency) {
            throw new RuntimeException("Currency [{$price->currency_code}] is missing for an active seller plan price.");
        }

        $decimalPlaces = (int) $currency->decimal_places;
        [$wholeAmount, $fractionalAmount] = array_pad(explode('.', (string) $price->amount, 2), 2, '');
        $amount = number_format((int) $wholeAmount, 0, '.', ',');

        if ($decimalPlaces > 0) {
            $amount .= '.'.substr(str_pad($fractionalAmount, $decimalPlaces, '0'), 0, $decimalPlaces);
        }

        $symbol = (string) $currency->symbol;
        $separator = mb_strlen($symbol) > 1 ? ' ' : '';

        return $symbol.$separator.$amount;
    }

    private function formatCommissionRate(string $rate): string
    {
        [$wholeAmount, $fractionalAmount] = array_pad(
            explode('.', rtrim(rtrim(number_format((float) $rate, 4, '.', ''), '0'), '.'), 2),
            2,
            '',
        );

        return $wholeAmount.'.'.str_pad($fractionalAmount, 2, '0').'%';
    }

    /**
     * @return array{label:string,value:string,included:bool}
     */
    private function formatFeature(SellerPlanFeature $feature): array
    {
        return match ($feature->value_type) {
            'boolean' => [
                'label' => $feature->label,
                'value' => $feature->bool_value ? 'Included' : 'Not included',
                'included' => $feature->bool_value,
            ],
            'limit' => [
                'label' => $feature->label,
                'value' => $feature->is_unlimited
                    ? 'Unlimited'
                    : number_format((int) $feature->limit_value),
                'included' => true,
            ],
            'text' => [
                'label' => $feature->label,
                'value' => (string) $feature->text_value,
                'included' => filled($feature->text_value),
            ],
            default => throw new RuntimeException("Unsupported seller plan feature type [{$feature->value_type}]."),
        };
    }

    private function planIcon(?string $icon): string
    {
        return in_array($icon, ['store', 'zap', 'shopping-bag'], true)
            ? $icon
            : 'tag';
    }
}
