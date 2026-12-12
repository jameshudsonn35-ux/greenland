<?php

namespace App\Services\Providers\Bills;

use App\Enums\BillPaymentType;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Providers\Bills\Contracts\BillPaymentProvider;
use App\Services\Providers\Bills\Data\BillPaymentProviderContext;
use App\Services\Providers\ProviderCredentials;
use RuntimeException;

final class BillPaymentManager
{
    public function __construct(
        private readonly ProviderCredentials $credentials,
    ) {}

    public function forCountry(BillPaymentType $service, Country $country): BillPaymentProviderContext
    {
        if (! $country->is_active || ! $country->allows('checkout')) {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        $capability = ProviderCapability::query()
            ->where('capability', $service->capability())
            ->where('country_code', strtoupper($country->iso2))
            ->where('is_enabled', true)
            ->where('is_default', true)
            ->with('provider.accounts')
            ->first();

        if ($capability === null) {
            $hasCountryConfiguration = ProviderCapability::query()
                ->where('capability', $service->capability())
                ->where('country_code', strtoupper($country->iso2))
                ->exists();

            if ($hasCountryConfiguration) {
                throw BillPaymentUnavailableException::providerNotReady();
            }

            $capability = ProviderCapability::query()
                ->where('capability', $service->capability())
                ->where('country_code', '*')
                ->where('is_enabled', true)
                ->where('is_default', true)
                ->with('provider.accounts')
                ->first();
        }

        $provider = $capability?->provider;

        if ($capability === null || ! $provider instanceof Provider || ! $provider->isUsable()
            || $provider->commercial_approved_at === null) {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        $account = $provider->accounts
            ->first(fn (ProviderAccount $account): bool => $account->environment === config('bill-payments.provider_environment')
                && $account->status === 'valid');

        if ($account === null) {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        return new BillPaymentProviderContext(
            capability: $capability,
            provider: $provider,
            account: $account,
            adapter: $this->adapterFor($capability->provider, $account, $service),
        );
    }

    public function adapterFor(
        Provider $provider,
        ProviderAccount $account,
        BillPaymentType $service,
    ): BillPaymentProvider {
        if ((int) $account->provider_id !== (int) $provider->getKey() || $account->status !== 'valid') {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        $adapterClass = config('providers.bill_payment_adapters.'.$provider->slug);

        if (! is_string($adapterClass)
            || ! class_exists($adapterClass)
            || ! is_a($adapterClass, BillPaymentProvider::class, true)
            || $provider->adapter_class !== $adapterClass) {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        $adapter = app($adapterClass);

        if (! in_array($service, $adapter->supportedServices(), true)) {
            throw BillPaymentUnavailableException::providerNotReady();
        }

        try {
            foreach ($adapter->requiredCredentials() as $credential) {
                $this->credentials->get($account, $credential);
            }
        } catch (RuntimeException $exception) {
            throw new BillPaymentProviderException(
                safeErrorCode: 'credentials_not_ready',
                message: 'Bill-payment provider credentials are not ready.',
                previous: $exception,
            );
        }

        return $adapter;
    }
}
