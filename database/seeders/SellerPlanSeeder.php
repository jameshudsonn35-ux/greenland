<?php

namespace Database\Seeders;

use App\Enums\SellerFeatureKey;
use App\Models\Currency;
use App\Models\SellerPlan;
use App\Models\SellerPlanFeature;
use App\Models\SellerPlanPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SellerPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = (array) config('greenland.seller_plans', []);

        if ($plans === []) {
            throw new RuntimeException('No seller plans are configured in greenland.seller_plans.');
        }

        DB::transaction(function () use ($plans): void {
            $currencyCodes = [];

            foreach ($plans as $plan) {
                foreach ((array) ($plan['prices'] ?? []) as $price) {
                    if (! is_array($price) || $this->isBlank($price['amount'] ?? null)) {
                        continue;
                    }

                    $currencyCodes[] = $this->requiredString($price['currency_code'] ?? null, 'currency_code');
                }
            }

            $currencies = Currency::query()
                ->whereIn('code', array_values(array_unique($currencyCodes)))
                ->get()
                ->keyBy('code');

            $missingCurrencies = array_diff(array_unique($currencyCodes), $currencies->keys()->all());

            if ($missingCurrencies !== []) {
                throw new RuntimeException('Seller plan currencies must be seeded first: '.implode(', ', $missingCurrencies).'.');
            }

            foreach ($plans as $plan) {
                if (! is_array($plan)) {
                    throw new InvalidArgumentException('Each seller plan configuration must be an array.');
                }

                $this->syncPlan($plan, $currencies);
            }
        });

        $this->command?->info('Seller plans and prices seeded: '.count($plans));
    }

    /**
     * @param  array<string,mixed>  $definition
     * @param  Collection<string,Currency>  $currencies
     */
    private function syncPlan(array $definition, Collection $currencies): void
    {
        $slug = $this->requiredString($definition['slug'] ?? null, 'slug');
        $plan = SellerPlan::withTrashed()->where('slug', $slug)->first();
        $isNew = $plan === null;

        $plan ??= new SellerPlan(['slug' => $slug, 'version' => 1]);

        if ($plan->trashed()) {
            $plan->restore();
        }

        $currentVersion = (int) $plan->version;
        $plan->fill([
            'name' => $this->requiredString($definition['name'] ?? null, 'name'),
            'description' => $definition['description'] ?? null,
            'media_type' => 'none',
            'image' => null,
            'image_alt' => null,
            'icon' => $this->requiredString($definition['icon'] ?? null, 'icon'),
            'glyph' => null,
            'color' => $this->requiredString($definition['color'] ?? null, 'color'),
            'is_active' => (bool) ($definition['is_active'] ?? true),
            'is_public' => (bool) ($definition['is_public'] ?? true),
            'is_popular' => (bool) ($definition['is_popular'] ?? false),
            'sort_order' => $this->boundedInteger($definition['sort_order'] ?? null, 'sort_order', 0, 65535),
            'commission_rate' => $this->commissionRate($definition['commission_rate'] ?? null),
            'trial_days' => $this->boundedInteger($definition['trial_days'] ?? null, 'trial_days', 0, 65535),
            'grace_days' => $this->boundedInteger($definition['grace_days'] ?? null, 'grace_days', 0, 65535),
        ]);
        $planFieldsChanged = $plan->isDirty();
        $plan->save();

        $featuresChanged = $this->syncFeatures($plan, (array) ($definition['features'] ?? []));
        $pricesChanged = $this->syncPrices($plan, (array) ($definition['prices'] ?? []), $currencies);

        if (! $isNew && ($planFieldsChanged || $featuresChanged || $pricesChanged)) {
            $plan->forceFill(['version' => $currentVersion + 1])->save();
        }
    }

    /**
     * @param  list<array<string,mixed>>  $definitions
     */
    private function syncFeatures(SellerPlan $plan, array $definitions): bool
    {
        if ($definitions === []) {
            throw new InvalidArgumentException("Seller plan [{$plan->slug}] must define at least one feature.");
        }

        $featureKeys = [];
        $changed = false;

        foreach ($definitions as $index => $definition) {
            if (! is_array($definition)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] has an invalid feature definition.");
            }

            $featureKey = $this->requiredString($definition['feature_key'] ?? null, 'feature_key');

            if (SellerFeatureKey::tryFrom($featureKey) === null) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] uses an unsupported feature key [{$featureKey}].");
            }

            if (in_array($featureKey, $featureKeys, true)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] repeats feature key [{$featureKey}].");
            }

            $valueType = $this->requiredString($definition['value_type'] ?? null, 'value_type');

            if (! in_array($valueType, ['boolean', 'limit', 'text'], true)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] has an unsupported value type [{$valueType}].");
            }

            $isUnlimited = $valueType === 'limit' && (bool) ($definition['is_unlimited'] ?? false);
            $limitValue = $valueType === 'limit' && ! $isUnlimited
                ? $this->boundedInteger($definition['limit_value'] ?? null, 'limit_value', 0, PHP_INT_MAX)
                : null;
            $textValue = $valueType === 'text'
                ? $this->requiredString($definition['text_value'] ?? null, 'text_value')
                : null;

            $feature = SellerPlanFeature::query()->updateOrCreate(
                [
                    'seller_plan_id' => $plan->id,
                    'feature_key' => $featureKey,
                ],
                [
                    'label' => $this->requiredString($definition['label'] ?? null, 'feature label'),
                    'value_type' => $valueType,
                    'bool_value' => $valueType === 'boolean' && (bool) ($definition['bool_value'] ?? false),
                    'limit_value' => $limitValue,
                    'is_unlimited' => $isUnlimited,
                    'text_value' => $textValue,
                    'icon' => is_string($definition['icon'] ?? null) ? $definition['icon'] : null,
                    'sort_order' => $this->boundedInteger($definition['sort_order'] ?? ($index + 1) * 10, 'feature sort_order', 0, 65535),
                ],
            );

            $featureKeys[] = $featureKey;
            $changed = $changed || $feature->wasRecentlyCreated || $feature->wasChanged();
        }

        $removedFeatures = $plan->features()
            ->whereNotIn('feature_key', $featureKeys)
            ->delete();

        return $changed || $removedFeatures > 0;
    }

    /**
     * @param  list<array<string,mixed>>  $definitions
     * @param  Collection<string,Currency>  $currencies
     */
    private function syncPrices(SellerPlan $plan, array $definitions, Collection $currencies): bool
    {
        $seenPriceKeys = [];
        $hasMonthlyUsdPrice = false;
        $changed = false;

        foreach ($definitions as $definition) {
            if (! is_array($definition)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] has an invalid price definition.");
            }

            $billingCycle = $this->requiredString($definition['billing_cycle'] ?? null, 'billing_cycle');

            if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] has an unsupported billing cycle [{$billingCycle}].");
            }

            $currencyCode = $this->requiredString($definition['currency_code'] ?? null, 'currency_code');
            $priceKey = $billingCycle.':'.$currencyCode;

            if (in_array($priceKey, $seenPriceKeys, true)) {
                throw new InvalidArgumentException("Seller plan [{$plan->slug}] repeats price [{$priceKey}].");
            }

            $seenPriceKeys[] = $priceKey;
            $rawAmount = $definition['amount'] ?? null;
            $currency = $currencies->get($currencyCode);
            $amount = $this->priceAmount($rawAmount, $currency?->decimal_places ?? 2, $plan->slug, $billingCycle);

            if ($billingCycle === 'monthly' && $currencyCode === 'USD' && $amount !== null) {
                $hasMonthlyUsdPrice = true;
            }

            $changed = $this->syncPrice($plan, $billingCycle, $currencyCode, $amount) || $changed;
        }

        if (! $hasMonthlyUsdPrice) {
            throw new InvalidArgumentException("Seller plan [{$plan->slug}] must have a monthly USD price.");
        }

        return $changed;
    }

    private function syncPrice(SellerPlan $plan, string $billingCycle, string $currencyCode, ?string $amount): bool
    {
        $activePrices = $plan->prices()
            ->where('billing_cycle', $billingCycle)
            ->where('currency_code', $currencyCode)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();

        if ($amount === null) {
            return $this->deactivatePrices($activePrices);
        }

        $normalizedAmount = $this->normalizeDecimal($amount);
        $matchingPrice = $activePrices->first(
            fn (SellerPlanPrice $price): bool => $this->normalizeDecimal((string) $price->amount) === $normalizedAmount,
        );

        if ($matchingPrice !== null) {
            $otherActivePrices = $activePrices->reject(
                fn (SellerPlanPrice $price): bool => $price->is($matchingPrice),
            );

            return $this->deactivatePrices($otherActivePrices);
        }

        $this->deactivatePrices($activePrices);
        $effectiveAt = now();

        $plan->prices()->create([
            'billing_cycle' => $billingCycle,
            'currency_code' => $currencyCode,
            'amount' => $amount,
            'is_active' => true,
            'effective_from' => $effectiveAt,
            'effective_to' => null,
        ]);

        return true;
    }

    /**
     * @param  Collection<int,SellerPlanPrice>  $prices
     */
    private function deactivatePrices(Collection $prices): bool
    {
        if ($prices->isEmpty()) {
            return false;
        }

        $effectiveTo = now();

        foreach ($prices as $price) {
            $price->forceFill([
                'is_active' => false,
                'effective_to' => $effectiveTo,
            ])->save();
        }

        return true;
    }

    private function commissionRate(mixed $value): string
    {
        $rate = $this->decimalString($value, 3, 4, 'commission_rate');

        if ((float) $rate > 100) {
            throw new InvalidArgumentException('Seller plan commission rates cannot exceed 100 percent.');
        }

        return $rate;
    }

    private function priceAmount(mixed $value, int $decimalPlaces, string $slug, string $billingCycle): ?string
    {
        if ($this->isBlank($value)) {
            return null;
        }

        try {
            return $this->decimalString($value, 16, $decimalPlaces, 'price');
        } catch (InvalidArgumentException $exception) {
            throw new InvalidArgumentException(
                "Seller plan [{$slug}] has an invalid {$billingCycle} price amount.",
                previous: $exception,
            );
        }
    }

    private function decimalString(mixed $value, int $integerDigits, int $decimalPlaces, string $field): string
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException("Seller plan {$field} must be a non-negative decimal string.");
        }

        $fractionPattern = $decimalPlaces > 0 ? '(?:\\.\\d{1,'.$decimalPlaces.'})?' : '';

        if (preg_match('/\\A\\d{1,'.$integerDigits.'}'.$fractionPattern.'\\z/D', (string) $value) !== 1) {
            throw new InvalidArgumentException("Seller plan {$field} must be a non-negative decimal string.");
        }

        return (string) $value;
    }

    private function normalizeDecimal(string $value): string
    {
        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $integer = ltrim($integer, '0') ?: '0';
        $fraction = rtrim($fraction, '0');

        return $fraction === '' ? $integer : $integer.'.'.$fraction;
    }

    private function requiredString(mixed $value, string $field): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Seller plan {$field} must be a non-empty string.");
        }

        return trim($value);
    }

    private function boundedInteger(mixed $value, string $field, int $minimum, int $maximum): int
    {
        if (! is_int($value) && (! is_string($value) || preg_match('/\\A\\d+\\z/D', $value) !== 1)) {
            throw new InvalidArgumentException("Seller plan {$field} must be an integer.");
        }

        $integer = (int) $value;

        if ($integer < $minimum || $integer > $maximum) {
            throw new InvalidArgumentException("Seller plan {$field} must be between {$minimum} and {$maximum}.");
        }

        return $integer;
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
