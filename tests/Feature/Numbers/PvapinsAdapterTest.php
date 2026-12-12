<?php

use App\Enums\NumberActivationStatus;
use App\Enums\NumberPurchaseOutcome;
use App\Exceptions\NumberProviderException;
use App\Models\ProviderAccount;
use App\Services\Providers\Numbers\Adapters\PvapinsAdapter;
use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function pvapins(): PvapinsAdapter
{
    $credentials = new class extends ProviderCredentials
    {
        public function get(ProviderAccount $account, string $name): string
        {
            return 'test-key';
        }
    };

    return new PvapinsAdapter(new ProviderAccount, $credentials);
}

function numberRequest(string $max = '0.200000'): NumberPurchaseRequest
{
    return new NumberPurchaseRequest(
        idempotencyKey: 'num:1:abcdefabcdefabcdef',
        serviceCode: 'whatsapp',
        countryCode: 'US',
        operator: '2',
        providerServiceCode: 'wa',
        providerCountryCode: 'US',
        providerOperatorCode: '2',
        maximumProviderCost: $max,
        providerCurrency: 'USD',
    );
}

function fakeOperators(float $price = 0.15): array
{
    return ['https://api.pvapins.com/api/v1/operators*' => Http::response(['operators' => [['operator' => 2, 'label' => 'Operator 2', 'price' => $price, 'count' => 42]]])];
}

it('allocates a number and sends the key and idempotency header', function () {
    Http::fake(fakeOperators() + [
        'https://api.pvapins.com/api/v1/orders' => Http::response([
            'id' => '1048576', 'phoneNumber' => '+15551234567', 'status' => 'active', 'price' => 0.15,
            'expiresAt' => '2026-08-10T12:20:00.000Z', 'expires_in' => 1200,
        ]),
    ]);

    $result = pvapins()->purchaseActivation(numberRequest());

    expect($result->outcome)->toBe(NumberPurchaseOutcome::Allocated)
        ->and($result->providerReference)->toBe('1048576')
        ->and($result->phoneNumber)->toBe('+15551234567')
        ->and($result->providerCost)->toBe('0.150000')
        ->and($result->providerCostCurrency)->toBe('USD');

    Http::assertSent(fn (Request $r) => $r->method() === 'POST'
        && $r->hasHeader('Idempotency-Key', 'num:1:abcdefabcdefabcdef')
        && $r->hasHeader('X-API-Key', 'test-key')
        && $r['operator'] === 2 && $r['country'] === 'US' && $r['service'] === 'wa');
});

it('refuses to order when the live price is above the ceiling', function () {
    Http::fake(fakeOperators(0.25) + ['https://api.pvapins.com/api/v1/orders' => Http::response([], 200)]);

    $result = pvapins()->purchaseActivation(numberRequest('0.200000'));

    expect($result->outcome)->toBe(NumberPurchaseOutcome::Rejected)
        ->and($result->safeErrorCode)->toBe('price_changed');

    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
});

it('maps definitive provider errors', function (int $status, array $body, NumberPurchaseOutcome $expected) {
    Http::fake(fakeOperators() + ['https://api.pvapins.com/api/v1/orders' => Http::response($body, $status)]);

    expect(pvapins()->purchaseActivation(numberRequest())->outcome)->toBe($expected);
})->with([
    'no balance' => [402, ['error' => 'NO_BALANCE'], NumberPurchaseOutcome::InsufficientProviderBalance],
    'no numbers' => [409, ['error' => 'NO_NUMBERS'], NumberPurchaseOutcome::NoStock],
    'bad service' => [404, ['error' => 'BAD_SERVICE'], NumberPurchaseOutcome::Rejected],
    'supplier disabled' => [503, ['error' => 'SUPPLIER_DISABLED'], NumberPurchaseOutcome::Rejected],
    'rate limited' => [429, ['error' => 'RATE_LIMITED'], NumberPurchaseOutcome::Rejected],
]);

it('treats unclear results as ambiguous, never as a failure', function (int $status, array $body) {
    Http::fake(fakeOperators() + ['https://api.pvapins.com/api/v1/orders' => Http::response($body, $status)]);

    expect(pvapins()->purchaseActivation(numberRequest())->outcome)->toBe(NumberPurchaseOutcome::Ambiguous);
})->with([
    'in flight' => [409, ['error' => 'IN_FLIGHT']],
    'supplier error' => [502, ['error' => 'SUPPLIER_ERROR']],
    'server error' => [500, []],
    'malformed success' => [200, ['id' => '1']],
]);

it('treats a timeout as ambiguous', function () {
    Http::fake(fakeOperators() + ['https://api.pvapins.com/api/v1/orders' => fn () => throw new ConnectionException('timed out')]);

    expect(pvapins()->purchaseActivation(numberRequest())->outcome)->toBe(NumberPurchaseOutcome::Ambiguous);
});

it('reads an order that is waiting, delivered, and expired', function () {
    Http::fake(['https://api.pvapins.com/api/v1/orders/1' => Http::response(['id' => '1', 'status' => 'active', 'phoneNumber' => '+15551234567'])]);
    $waiting = pvapins()->activationStatus('1');
    expect($waiting->activationStatus)->toBe(NumberActivationStatus::WaitingForSms)->and($waiting->messages)->toBe([]);

    Http::fake(['https://api.pvapins.com/api/v1/orders/2' => Http::response(['id' => '2', 'status' => 'completed', 'otpCode' => '418494', 'completedAt' => '2026-08-10T12:01:44.000Z'])]);
    $done = pvapins()->activationStatus('2');
    expect($done->activationStatus)->toBe(NumberActivationStatus::SmsReceived)
        ->and($done->messages)->toHaveCount(1)
        ->and($done->messages[0]->code)->toBe('418494');

    Http::fake(['https://api.pvapins.com/api/v1/orders/3' => Http::response(['id' => '3', 'status' => 'expired'])]);
    expect(pvapins()->activationStatus('3')->activationStatus)->toBe(NumberActivationStatus::Expired);
});

it('reports an unknown order and refuses odd references', function () {
    Http::fake(['https://api.pvapins.com/api/v1/orders/9' => Http::response(['error' => 'NOT_FOUND'], 404)]);

    expect(pvapins()->activationStatus('9')->safeErrorCode)->toBe('not_found');
    expect(fn () => pvapins()->activationStatus('../account'))->toThrow(NumberProviderException::class);
});

it('does not support cancel or extra SMS', function () {
    expect(fn () => pvapins()->cancelActivation('1'))->toThrow(NumberProviderException::class)
        ->and(fn () => pvapins()->requestAnotherSms('1'))->toThrow(NumberProviderException::class);
});