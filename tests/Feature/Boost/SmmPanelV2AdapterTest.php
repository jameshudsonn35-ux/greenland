<?php

use App\Services\Boost\Adapters\SmmPanelV2Adapter;
use App\Services\Boost\BoostProviderException;
use App\Services\Boost\Data\PlaceOrderRequest;
use App\Services\Boost\Data\PlaceOutcome;
use App\Services\Boost\Data\ProviderPhase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

function smmAdapter(array $over = []): SmmPanelV2Adapter
{
    return new SmmPanelV2Adapter('testpanel', $over + ['api_url' => 'https://panel.test/api/v2', 'api_key' => 'SECRETKEY']);
}

it('parses services and skips ones it cannot price safely', function () {
    Http::fake(['panel.test/*' => Http::response([
        ['service' => 1, 'name' => 'Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => '50', 'max' => '10000', 'refill' => true, 'cancel' => false],
        ['service' => 2, 'name' => 'Bad rate', 'type' => 'Default', 'category' => 'x', 'rate' => 'abc', 'min' => 1, 'max' => 2],
        ['service' => 3, 'name' => 'Bad range', 'type' => 'Default', 'category' => 'x', 'rate' => '1', 'min' => 100, 'max' => 10],
    ])]);

    $services = smmAdapter()->services();

    expect($services)->toHaveCount(1)
        ->and($services[0]->id)->toBe('1')->and($services[0]->rate)->toBe('0.90')
        ->and($services[0]->min)->toBe(50)->and($services[0]->refill)->toBeTrue()->and($services[0]->cancel)->toBeFalse()
        ->and($services[0]->isPlain())->toBeTrue();
});

it('accepts an order only when an order id comes back, and sends the right fields', function () {
    Http::fake(['panel.test/*' => Http::response(['order' => 23501])]);

    $result = smmAdapter()->placeOrder(new PlaceOrderRequest('12', 'https://example.com/me', 500));

    expect($result->outcome)->toBe(PlaceOutcome::Accepted)->and($result->providerOrderId)->toBe('23501');
    Http::assertSent(fn ($r) => $r['action'] === 'add' && $r['service'] === '12' && $r['quantity'] === 500 && $r['key'] === 'SECRETKEY');
});

it('treats an error answer as definitely not placed and redacts the key', function () {
    Http::fake(['panel.test/*' => Http::response(['error' => 'Not enough funds <b>SECRETKEY</b>'])]);

    $result = smmAdapter()->placeOrder(new PlaceOrderRequest('12', 'https://example.com/me', 500));

    expect($result->outcome)->toBe(PlaceOutcome::Rejected)
        ->and($result->message)->not->toContain('SECRETKEY')->not->toContain('<b>');
});

it('treats a timeout as ambiguous and never retries an order', function () {
    $calls = 0;
    Http::fake(function () use (&$calls) {
        $calls++;
        throw new ConnectionException('timed out');
    });

    $result = smmAdapter()->placeOrder(new PlaceOrderRequest('12', 'https://example.com/me', 500));

    expect($result->outcome)->toBe(PlaceOutcome::Ambiguous)->and($calls)->toBe(1);
});

it('treats server errors and garbage as ambiguous', function () {
    Http::fake(['panel.test/*' => Http::response('<html>oops</html>', 502)]);
    expect(smmAdapter()->placeOrder(new PlaceOrderRequest('1', 'https://example.com/me', 10))->outcome)->toBe(PlaceOutcome::Ambiguous);

    Http::fake(['panel.test/*' => Http::response(['order' => 'abc'])]);
    expect(smmAdapter()->placeOrder(new PlaceOrderRequest('1', 'https://example.com/me', 10))->outcome)->toBe(PlaceOutcome::Ambiguous);
});

it('retries reads but gives up after the configured attempts', function () {
    Sleep::fake();
    $calls = 0;
    Http::fake(function () use (&$calls) {
        $calls++;

        if ($calls < 3) {
            throw new ConnectionException('blip');
        }

        return Http::response(['balance' => '12.5', 'currency' => 'usd']);
    });

    $balance = smmAdapter()->balance();

    expect($balance->amount)->toBe('12.5')->and($balance->currency)->toBe('USD')->and($calls)->toBe(3);
});

it('reads single and batch statuses', function () {
    Http::fake(['panel.test/*' => Http::response([
        '1' => ['charge' => '0.27819', 'start_count' => '3572', 'status' => 'Partial', 'remains' => '157', 'currency' => 'USD'],
        '10' => ['error' => 'Incorrect order ID'],
    ])]);

    $out = smmAdapter()->statuses(['1', '10']);

    expect($out['1']->phase)->toBe(ProviderPhase::Partial)->and($out['1']->remains)->toBe(157)
        ->and($out['1']->startCount)->toBe(3572)->and($out['1']->charge)->toBe('0.27819')
        ->and($out['10'])->toBeNull();
    Http::assertSent(fn ($r) => $r['orders'] === '1,10');
});

it('parses cancel results as requests', function () {
    Http::fake(['panel.test/*' => Http::response([['order' => 9, 'cancel' => 1], ['order' => 2, 'cancel' => ['error' => 'No']]])]);

    expect(smmAdapter()->cancel(['9', '2', '3']))->toBe(['9' => true, '2' => false, '3' => false]);
});

it('refuses to send anything when not configured or not https', function () {
    Http::fake();

    expect(smmAdapter(['api_key' => ''])->placeOrder(new PlaceOrderRequest('1', 'https://example.com/me', 10))->outcome)->toBe(PlaceOutcome::Rejected)
        ->and(smmAdapter(['api_url' => 'http://panel.test/api'])->placeOrder(new PlaceOrderRequest('1', 'https://example.com/me', 10))->outcome)->toBe(PlaceOutcome::Rejected);

    expect(fn () => smmAdapter(['api_key' => ''])->services())->toThrow(BoostProviderException::class);
    Http::assertNothingSent();
});

it('rejects malformed provider order ids before sending', function () {
    Http::fake();

    expect(fn () => smmAdapter()->status('1,2; drop'))->toThrow(BoostProviderException::class);
    Http::assertNothingSent();
});