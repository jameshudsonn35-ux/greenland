<?php

use App\Enums\BillPaymentType;
use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Services\Providers\Bills\Adapters\VtpassBillPaymentAdapter;
use App\Services\Providers\Proxies\Adapters\IproyalResidentialAdapter;
use Database\Seeders\ProviderCatalogSeeder;

it('seeds the implemented proxy provider as the default and other candidates disabled', function (): void {
    app(ProviderCatalogSeeder::class)->run();
    app(ProviderCatalogSeeder::class)->run();

    $iproyal = Provider::query()
        ->where('slug', 'iproyal')
        ->with(['accounts', 'capabilities' => fn ($query) => $query->where('capability', 'proxy')])
        ->firstOrFail();

    expect($iproyal->is_enabled)->toBeTrue()
        ->and($iproyal->adapter_class)->toBe(IproyalResidentialAdapter::class)
        ->and($iproyal->accounts)->toHaveCount(1)
        ->and($iproyal->accounts->first()->credential_refs)
        ->toBe(['api_token' => 'PROXY_IPROYAL_RESIDENTIAL_API_TOKEN'])
        ->and($iproyal->capabilities)->toHaveCount(1)
        ->and($iproyal->capabilities->first()->is_enabled)->toBeTrue()
        ->and($iproyal->capabilities->first()->is_default)->toBeTrue();

    $leads = Provider::query()
        ->whereIn('slug', ['webshare', 'decodo', 'oxylabs', 'brightdata', 'dataimpulse'])
        ->with(['capabilities' => fn ($query) => $query->where('capability', 'proxy')])
        ->get();

    expect($leads)->toHaveCount(5);

    foreach ($leads as $provider) {
        expect($provider->is_enabled)->toBeFalse()
            ->and($provider->adapter_class)->toBeNull()
            ->and($provider->capabilities->first()->is_enabled)->toBeFalse()
            ->and($provider->capabilities->first()->is_default)->toBeFalse();
    }

    expect(ProviderCapability::query()
        ->where('capability', 'proxy')
        ->where('country_code', '*')
        ->where('is_default', true)
        ->count())->toBe(1);
});

it('seeds bill-payment candidates disabled for Nigeria without defaults', function (): void {
    app(ProviderCatalogSeeder::class)->run();
    app(ProviderCatalogSeeder::class)->run();

    $providerSlugs = [
        'vtpass',
        'interswitch_quickteller',
        'flutterwave_bills',
        'baxi',
        'clubkonnect',
        'reloadly',
        'dt_one',
        'ding',
    ];
    $billCapabilities = array_map(
        static fn (BillPaymentType $type): string => $type->value,
        BillPaymentType::cases(),
    );
    $providers = Provider::query()
        ->whereIn('slug', $providerSlugs)
        ->with(['accounts', 'capabilities'])
        ->get();

    expect($providers)->toHaveCount(count($providerSlugs));

    foreach ($providers as $provider) {
        $capabilities = $provider->capabilities
            ->whereIn('capability', $billCapabilities);

        expect($provider->is_enabled)->toBeFalse()
            ->and($capabilities)->not->toBeEmpty();

        if ($provider->slug === 'vtpass') {
            $accounts = $provider->accounts->keyBy('environment');

            expect($provider->adapter_class)->toBe(VtpassBillPaymentAdapter::class)
                ->and($accounts)->toHaveCount(2)
                ->and($accounts->get('production')->status)->toBe('unverified')
                ->and($accounts->get('production')->credential_refs)->toBe([
                    'api_key' => 'BILL_VTPASS_API_KEY',
                    'public_key' => 'BILL_VTPASS_PUBLIC_KEY',
                    'secret_key' => 'BILL_VTPASS_SECRET_KEY',
                ])
                ->and($accounts->get('sandbox')->status)->toBe('unverified')
                ->and($accounts->get('sandbox')->credential_refs)->toBe([
                    'api_key' => 'BILL_VTPASS_SANDBOX_API_KEY',
                    'public_key' => 'BILL_VTPASS_SANDBOX_PUBLIC_KEY',
                    'secret_key' => 'BILL_VTPASS_SANDBOX_SECRET_KEY',
                ]);
        } else {
            expect($provider->adapter_class)->toBeNull()
                ->and($provider->accounts)->toBeEmpty();
        }

        foreach ($capabilities as $capability) {
            expect($capability->country_code)->toBe('NG')
                ->and($capability->is_enabled)->toBeFalse()
                ->and($capability->is_default)->toBeFalse();
        }
    }
});
