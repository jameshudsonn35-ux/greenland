<?php

use App\Enums\BillOrderStatus;
use App\Enums\BillPaymentType;
use App\Models\BillOrder;
use App\Models\BillProduct;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Services\Providers\Bills\Adapters\VtpassBillPaymentAdapter;
use App\Services\Providers\Bills\BillPaymentProviderException;
use Carbon\CarbonImmutable;
use Database\Seeders\ProviderCatalogSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    app(ProviderCatalogSeeder::class)->run();
    $this->travelTo(CarbonImmutable::parse('2025-01-15 12:00:00', 'Africa/Lagos'));

    config([
        'services_secrets.BILL_VTPASS_SANDBOX_API_KEY' => 'sandbox-api-key',
        'services_secrets.BILL_VTPASS_SANDBOX_PUBLIC_KEY' => 'sandbox-public-key',
        'services_secrets.BILL_VTPASS_SANDBOX_SECRET_KEY' => 'sandbox-secret-key',
    ]);
});

it('syncs fixed cable products from the verified VTpass variation response', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'sandbox.vtpass.com/api/services?identifier=tv-subscription' => Http::response([
            'response_description' => '000',
            'content' => [['serviceID' => 'dstv', 'name' => 'DSTV Subscription', 'convinience_fee' => 'N0']],
        ]),
        'sandbox.vtpass.com/api/service-variations?serviceID=dstv' => Http::response([
            'response_description' => '000',
            'content' => [
                'variations' => [[
                    'variation_code' => 'dstv-padi',
                    'name' => 'DStv Padi',
                    'variation_amount' => '1850.00',
                    'fixedPrice' => 'Yes',
                ]],
            ],
        ]),
    ]);
    [$adapter, $account] = vtpassTestAdapter();
    $country = new Country;
    $country->forceFill(['iso2' => 'NG']);

    $catalog = iterator_to_array($adapter->fetchCatalog(
        $account,
        $country,
        BillPaymentType::CableTv,
    ));

    expect($catalog)->toHaveCount(1)
        ->and($catalog[0]->providerProductCode)->toBe('dstv:dstv-padi')
        ->and($catalog[0]->fixedAmount)->toBe('1850.00')
        ->and($catalog[0]->providerCostFixed)->toBe('1850.00')
        ->and($catalog[0]->requiresValidation)->toBeTrue()
        ->and($catalog[0]->customerFields[0]['name'])->toBe('smartcard_number');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.vtpass.com/api/services?identifier=tv-subscription'
        && $request->hasHeader('api-key', 'sandbox-api-key')
        && $request->hasHeader('public-key', 'sandbox-public-key'));
});

it('uses a stable dated request id and maps a confirmed electricity token', function (): void {
    Http::preventStrayRequests();
    $requestId = '202501151200abc123xyz987654321';
    Http::fake([
        'sandbox.vtpass.com/api/pay' => Http::response([
            'code' => '000',
            'requestId' => $requestId,
            'content' => ['transactions' => ['status' => 'delivered']],
            'token' => 'Token : 26362054405982757802',
            'units' => '79.9 kWh',
        ]),
    ]);
    [$adapter, $account] = vtpassTestAdapter();
    $order = new BillOrder;
    $order->forceFill([
        'service' => BillPaymentType::Electricity,
        'amount' => '2000.00',
        'customer_data' => ['meter_number' => '1111111111111', 'phone' => '08011111111'],
        'meta' => [
            'provider_request_id' => $requestId,
            'provider_service_id' => 'ikeja-electric',
            'provider_variation_code' => 'prepaid',
        ],
    ]);

    $result = $adapter->purchase($account, $order, $requestId);

    expect($result->status)->toBe(BillOrderStatus::Completed)
        ->and($result->providerReference)->toBe($requestId)
        ->and($result->fulfillmentData)->toBe([
            'token' => 'Token : 26362054405982757802',
            'units' => '79.9 kWh',
        ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.vtpass.com/api/pay'
        && $request->hasHeader('api-key', 'sandbox-api-key')
        && $request->hasHeader('secret-key', 'sandbox-secret-key')
        && $request['request_id'] === $requestId
        && $request['serviceID'] === 'ikeja-electric'
        && $request['variation_code'] === 'prepaid'
        && $request['billersCode'] === '1111111111111');
});

it('verifies an electricity meter using the selected meter type', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'sandbox.vtpass.com/api/merchant-verify' => Http::response([
            'code' => '020',
            'content' => ['Customer_Name' => 'Test Customer'],
        ]),
    ]);
    [$adapter, $account] = vtpassTestAdapter();
    $product = new BillProduct;
    $product->forceFill([
        'service' => BillPaymentType::Electricity,
        'meta' => ['service_id' => 'ikeja-electric', 'variation_code' => 'prepaid'],
    ]);

    $result = $adapter->validateCustomer($account, $product, [
        'meter_number' => '1111111111111',
    ]);

    expect($result->valid)->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.vtpass.com/api/merchant-verify'
        && $request->hasHeader('secret-key', 'sandbox-secret-key')
        && $request['serviceID'] === 'ikeja-electric'
        && $request['type'] === 'prepaid'
        && $request['billersCode'] === '1111111111111');
});

it('uses the stored request id to reconcile a pending provider transaction', function (): void {
    Http::preventStrayRequests();
    $requestId = '202501151200abc123xyz987654321';
    Http::fake([
        'sandbox.vtpass.com/api/requery' => Http::response([
            'code' => '099',
            'requestId' => $requestId,
        ]),
    ]);
    [$adapter, $account] = vtpassTestAdapter();
    $order = new BillOrder;
    $order->forceFill([
        'meta' => ['provider_request_id' => $requestId],
    ]);

    $result = $adapter->queryTransaction($account, $order);

    expect($result->status)->toBe(BillOrderStatus::Processing)
        ->and($result->providerReference)->toBe($requestId);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.vtpass.com/api/requery'
        && $request->hasHeader('secret-key', 'sandbox-secret-key')
        && $request['request_id'] === $requestId);
});

it('fails a definitively declined purchase without resubmitting it', function (): void {
    Http::preventStrayRequests();
    $requestId = '202501151200abc123xyz987654321';
    Http::fake([
        'sandbox.vtpass.com/api/pay' => Http::response([
            'code' => '016',
            'requestId' => $requestId,
        ]),
    ]);
    [$adapter, $account] = vtpassTestAdapter();
    $order = new BillOrder;
    $order->forceFill([
        'service' => BillPaymentType::Airtime,
        'amount' => '100.00',
        'customer_data' => ['phone' => '08011111111'],
        'meta' => [
            'provider_request_id' => $requestId,
            'provider_service_id' => 'mtn',
        ],
    ]);

    $result = $adapter->purchase($account, $order, $requestId);

    expect($result->status)->toBe(BillOrderStatus::Failed)
        ->and($result->safeErrorCode)->toBe('provider_declined');

    Http::assertSentCount(1);
});

it('keeps an uncertain purchase outcome pending for reconciliation', function (): void {
    Http::preventStrayRequests();
    $requestId = '202501151200abc123xyz987654321';
    Http::fake(['sandbox.vtpass.com/api/pay' => Http::failedConnection()]);
    [$adapter, $account] = vtpassTestAdapter();
    $order = new BillOrder;
    $order->forceFill([
        'service' => BillPaymentType::Airtime,
        'amount' => '100.00',
        'customer_data' => ['phone' => '08011111111'],
        'meta' => [
            'provider_request_id' => $requestId,
            'provider_service_id' => 'mtn',
        ],
    ]);

    $exception = null;

    try {
        $adapter->purchase($account, $order, $requestId);
    } catch (BillPaymentProviderException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(BillPaymentProviderException::class)
        ->and($exception?->outcomeUnknown)->toBeTrue();

    Http::assertSentCount(1);
});

/**
 * @return array{VtpassBillPaymentAdapter, ProviderAccount}
 */
function vtpassTestAdapter(): array
{
    $provider = Provider::query()->where('slug', 'vtpass')->firstOrFail();
    $account = ProviderAccount::query()
        ->where('provider_id', $provider->getKey())
        ->where('environment', 'sandbox')
        ->with('provider')
        ->firstOrFail();

    return [app(VtpassBillPaymentAdapter::class), $account];
}
