<?php

namespace App\Services\Bills;

use App\Enums\BillPaymentType;
use App\Models\BillProduct;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Providers\Bills\BillPaymentManager;
use App\Services\Providers\Bills\Data\BillCatalogItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class BillCatalogSyncService
{
    public function __construct(private readonly BillPaymentManager $providers) {}

    public function sync(Provider $provider, ProviderAccount $account, ProviderCapability $capability): int
    {
        $service = BillPaymentType::tryFrom((string) $capability->capability);
        $countryCode = strtoupper((string) $capability->country_code);
        $country = Country::query()
            ->where('iso2', $countryCode)
            ->where('is_active', true)
            ->first();

        if ($service === null || $countryCode === '*' || $country === null
            || (int) $capability->provider_id !== (int) $provider->getKey()) {
            throw new InvalidArgumentException('Catalog sync requires a matching bill capability for an active country.');
        }

        $adapter = $this->providers->adapterFor($provider, $account, $service);
        $items = [];
        $codes = [];

        foreach ($adapter->fetchCatalog($account, $country, $service) as $item) {
            if ($item->service !== $service) {
                throw new RuntimeException('The bill provider returned an invalid catalog item.');
            }

            $this->validateItem($item);

            if (isset($codes[$item->providerProductCode])) {
                throw new RuntimeException('The bill provider returned duplicate catalog product codes.');
            }

            $codes[$item->providerProductCode] = true;
            $items[] = $item;

            if (count($items) > 10000) {
                throw new RuntimeException('The bill provider catalog exceeded the supported item limit.');
            }
        }

        $activeCurrencies = Currency::query()->where('is_active', true)->pluck('code')
            ->map(static fn (string $code): string => strtoupper($code))
            ->all();

        foreach ($items as $item) {
            if (! in_array(strtoupper($item->currencyCode), $activeCurrencies, true)
                || ($item->providerCostCurrencyCode !== null
                    && ! in_array(strtoupper($item->providerCostCurrencyCode), $activeCurrencies, true))) {
                throw new RuntimeException('The bill provider catalog contains an inactive or unsupported currency.');
            }
        }

        $productCodes = array_keys($codes);

        return DB::transaction(function () use ($provider, $account, $capability, $country, $service, $items, $productCodes): int {
            $existingProducts = BillProduct::query()
                ->where('provider_id', $provider->getKey())
                ->where('provider_account_id', $account->getKey())
                ->where('country_id', $country->getKey())
                ->where('service', $service->value)
                ->lockForUpdate()
                ->get()
                ->keyBy('provider_product_code');

            $staleProducts = BillProduct::query()
                ->where('provider_id', $provider->getKey())
                ->where('provider_account_id', $account->getKey())
                ->where('country_id', $country->getKey())
                ->where('service', $service->value);

            if ($productCodes !== []) {
                $staleProducts->whereNotIn('provider_product_code', $productCodes);
            }

            $staleProducts->update(['is_active' => false]);

            foreach ($items as $item) {
                $product = $existingProducts->get($item->providerProductCode) ?? new BillProduct;
                $providerDataHash = hash('sha256', json_encode($item, JSON_THROW_ON_ERROR));

                if ($product->exists && $product->provider_data_hash !== $providerDataHash) {
                    $product->is_active = false;
                }

                $product->forceFill([
                    'provider_id' => $provider->getKey(),
                    'provider_account_id' => $account->getKey(),
                    'provider_capability_id' => $capability->getKey(),
                    'country_id' => $country->getKey(),
                    'service' => $service,
                    'biller_code' => $item->billerCode,
                    'biller_name' => $item->billerName,
                    'provider_product_code' => $item->providerProductCode,
                    'name' => $item->name,
                    'description' => $item->description,
                    'amount_type' => $item->amountType,
                    'currency_code' => strtoupper($item->currencyCode),
                    'provider_cost_currency' => $item->providerCostCurrencyCode === null
                        ? null
                        : strtoupper($item->providerCostCurrencyCode),
                    'fixed_amount' => $item->fixedAmount,
                    'minimum_amount' => $item->minimumAmount,
                    'maximum_amount' => $item->maximumAmount,
                    'provider_cost_fixed' => $item->providerCostFixed,
                    'provider_cost_rate' => $item->providerCostRate,
                    'service_fee_fixed' => $item->serviceFeeFixed,
                    'service_fee_percent' => $item->serviceFeePercent,
                    'customer_fields' => $item->customerFields,
                    'requires_validation' => $item->requiresValidation,
                    'last_synced_at' => now(),
                    'provider_data_hash' => $providerDataHash,
                    'meta' => $item->meta,
                ])->save();
            }

            return count($items);
        }, attempts: 3);
    }

    private function validateItem(BillCatalogItem $item): void
    {
        foreach ([
            'billerCode' => $item->billerCode,
            'billerName' => $item->billerName,
            'providerProductCode' => $item->providerProductCode,
            'name' => $item->name,
            'currencyCode' => $item->currencyCode,
        ] as $field => $value) {
            if (trim($value) === '') {
                throw new RuntimeException("The bill provider catalog contains an empty {$field}.");
            }
        }

        if (strlen($item->billerCode) > 120 || strlen($item->providerProductCode) > 120
            || strlen($item->currencyCode) > 10 || ($item->providerCostCurrencyCode !== null
                && strlen($item->providerCostCurrencyCode) > 10)) {
            throw new RuntimeException('The bill provider catalog contains a value that exceeds supported limits.');
        }

        if (count($item->customerFields) > 20) {
            throw new RuntimeException('The bill provider catalog contains too many customer fields.');
        }

        $fieldNames = [];

        foreach ($item->customerFields as $field) {
            if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/', $field['name']) !== 1
                || trim($field['label']) === ''
                || strlen($field['label']) > 120
                || ! in_array($field['type'], ['text', 'email', 'phone', 'account'], true)
                || isset($fieldNames[$field['name']])) {
                throw new RuntimeException('The bill provider catalog contains an invalid customer field definition.');
            }

            $fieldNames[$field['name']] = true;
        }
    }
}
