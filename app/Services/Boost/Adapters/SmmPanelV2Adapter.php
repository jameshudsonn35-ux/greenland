<?php

namespace App\Services\Boost\Adapters;

use App\Services\Boost\BoostProviderException;
use App\Services\Boost\Contracts\SocialEngagementProvider;
use App\Services\Boost\Data\PlaceOrderRequest;
use App\Services\Boost\Data\PlaceOrderResult;
use App\Services\Boost\Data\ProviderBalance;
use App\Services\Boost\Data\ProviderOrderStatus;
use App\Services\Boost\Data\ProviderService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Any panel that speaks the SMM API v2 convention: a form POST with key + action.
 * Only an HTTP 200 carrying an "error" key means "not placed". Everything else unclear is ambiguous.
 */
final class SmmPanelV2Adapter implements SocialEngagementProvider
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly string $slug, private readonly array $config) {}

    public function slug(): string
    {
        return $this->slug;
    }

    public function supports(string $feature): bool
    {
        return (bool) (((array) ($this->config['features'] ?? []))[$feature] ?? true);
    }

    public function services(): array
    {
        $rows = $this->call('services', [], true);

        if (! array_is_list($rows)) {
            throw BoostProviderException::malformed('The service list was not in the expected format.');
        }

        $services = [];

        foreach ($rows as $r) {
            if (! is_array($r)) {
                continue;
            }

            $id = $r['service'] ?? null;
            $rate = $this->decimal($r['rate'] ?? null);
            $min = filter_var($r['min'] ?? null, FILTER_VALIDATE_INT);
            $max = filter_var($r['max'] ?? null, FILTER_VALIDATE_INT);

            if (! is_scalar($id) || preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) $id) !== 1
                || $rate === null || $min === false || $max === false || $min < 1 || $max < $min) {
                continue; // a service we cannot price or bound safely is skipped, not guessed
            }

            $services[] = new ProviderService(
                id: (string) $id,
                name: mb_substr(trim(strip_tags((string) ($r['name'] ?? ''))), 0, 255),
                category: mb_substr(trim(strip_tags((string) ($r['category'] ?? ''))), 0, 255),
                type: mb_substr(trim(strip_tags((string) ($r['type'] ?? 'Default'))), 0, 60),
                rate: $rate,
                min: $min,
                max: $max,
                refill: filter_var($r['refill'] ?? false, FILTER_VALIDATE_BOOLEAN),
                cancel: filter_var($r['cancel'] ?? false, FILTER_VALIDATE_BOOLEAN),
                dripfeed: filter_var($r['dripfeed'] ?? false, FILTER_VALIDATE_BOOLEAN),
            );
        }

        return $services;
    }

    public function balance(): ProviderBalance
    {
        $json = $this->call('balance', [], true);
        $amount = $this->decimal($json['balance'] ?? null);
        $currency = $json['currency'] ?? null;

        if ($amount === null || ! is_string($currency) || preg_match('/^[A-Za-z]{3,10}$/', $currency) !== 1) {
            throw BoostProviderException::malformed('The balance response was not in the expected format.');
        }

        return new ProviderBalance($amount, strtoupper($currency));
    }

    public function placeOrder(PlaceOrderRequest $request): PlaceOrderResult
    {
        if ($request->quantity < 1 || $request->link === '' || mb_strlen($request->link) > 2048
            || preg_match('/[\x00-\x1F\x7F]/', $request->link) === 1) {
            return PlaceOrderResult::rejected('The order details were invalid. Nothing was sent.');
        }

        $params = ['service' => $request->serviceId, 'link' => $request->link, 'quantity' => $request->quantity];

        if ($request->comments !== null) {
            $params['comments'] = $request->comments;
        }

        try {
            $json = $this->call('add', $params); // never retried
        } catch (BoostProviderException $e) {
            return $e->orderDoesNotExist() ? PlaceOrderResult::rejected($e->getMessage()) : PlaceOrderResult::ambiguous($e->getMessage());
        }

        $id = $json['order'] ?? null;

        if (is_int($id) || (is_string($id) && preg_match('/^\d{1,20}$/', $id) === 1)) {
            return PlaceOrderResult::accepted((string) $id);
        }

        return PlaceOrderResult::ambiguous('The provider answered without an order id.');
    }

    public function status(string $providerOrderId): ProviderOrderStatus
    {
        $this->assertId($providerOrderId);

        return ProviderOrderStatus::fromArray($this->call('status', ['order' => $providerOrderId], true));
    }

    public function statuses(array $providerOrderIds): array
    {
        $ids = array_values(array_unique(array_map('strval', $providerOrderIds)));
        array_map($this->assertId(...), $ids);
        $out = array_fill_keys($ids, null);

        if (! $this->supports('batch_status')) {
            foreach ($ids as $id) {
                try {
                    $out[$id] = $this->status($id);
                } catch (BoostProviderException $e) {
                    if (! $e->orderDoesNotExist()) {
                        throw $e;
                    }
                }
            }

            return $out;
        }

        foreach (array_chunk($ids, max(1, (int) config('boost.max_status_batch', 100))) as $chunk) {
            $json = $this->call('status', ['orders' => implode(',', $chunk)], true);

            foreach ($chunk as $id) {
                $row = $json[$id] ?? null;
                $out[$id] = is_array($row) && ! array_key_exists('error', $row) ? ProviderOrderStatus::fromArray($row) : null;
            }
        }

        return $out;
    }

    public function cancel(array $providerOrderIds): array
    {
        $ids = array_values(array_unique(array_map('strval', $providerOrderIds)));
        array_map($this->assertId(...), $ids);
        $out = array_fill_keys($ids, false);

        foreach ($this->call('cancel', ['orders' => implode(',', $ids)]) as $item) {
            if (is_array($item) && isset($item['order']) && is_scalar($item['order']) && array_key_exists((string) $item['order'], $out)) {
                $out[(string) $item['order']] = in_array($item['cancel'] ?? null, [1, '1', true], true);
            }
        }

        return $out;
    }

    public function refill(string $providerOrderId): ?string
    {
        $this->assertId($providerOrderId);

        try {
            $json = $this->call('refill', ['order' => $providerOrderId]);
        } catch (BoostProviderException $e) {
            if ($e->kind === BoostProviderException::REJECTED) {
                return null;
            }

            throw $e;
        }

        $id = $json['refill'] ?? null;

        return is_scalar($id) && (string) $id !== '' ? mb_substr((string) $id, 0, 40) : null;
    }

        public function refillStatus(string $refillId): ?string
    {
        $this->assertId($refillId);

        try {
            $json = $this->call('refill_status', ['refill' => $refillId], true);
        } catch (BoostProviderException $e) {
            if ($e->kind === BoostProviderException::REJECTED) {
                return null;
            }

            throw $e;
        }

        $status = $json['status'] ?? null;

        return is_scalar($status) && trim((string) $status) !== '' ? mb_substr(trim((string) $status), 0, 40) : null;
    }

    /**
     * @param  array<string, scalar>  $params
     * @return array<int|string, mixed>
     *
     * @throws BoostProviderException
     */
    private function call(string $action, array $params = [], bool $safeToRetry = false): array
    {
        $url = trim((string) ($this->config['api_url'] ?? ''));
        $key = (string) ($this->config['api_key'] ?? '');

        if ($key === '' || ! str_starts_with($url, 'https://')) {
            throw BoostProviderException::notConfigured($this->slug);
        }

        try {
            $request = Http::asForm()->acceptJson()->withUserAgent('Greenland/1.0')
                ->timeout((int) config('boost.timeout', 20))
                ->connectTimeout((int) config('boost.connect_timeout', 5));

            if ($safeToRetry) {
                $request = $request->retry(max(1, (int) config('boost.read_attempts', 3)), 300, fn ($e) => $e instanceof ConnectionException, throw: false);
            }

            $response = $request->post($url, ['key' => $key, 'action' => $action] + $params);
        } catch (ConnectionException) {
            throw BoostProviderException::transport('The provider could not be reached or timed out.');
        }

        if ($response->status() !== 200) {
            throw BoostProviderException::transport('The provider responded with HTTP '.$response->status().'.');
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw BoostProviderException::malformed('The provider returned an unreadable response.');
        }

        if (array_key_exists('error', $json) && is_scalar($json['error'])) {
            throw BoostProviderException::rejected(str_replace($key, '[redacted]', (string) $json['error']));
        }

        return $json;
    }

    private function assertId(string $id): void
    {
        if (preg_match('/^\d{1,20}$/', $id) !== 1) {
            throw BoostProviderException::rejected('Invalid provider order id.');
        }
    }

    /** Exact decimal string, never scientific notation, or null. */
    private function decimal(mixed $value): ?string
    {
        if (is_float($value) || is_int($value)) {
            $value = rtrim(rtrim(number_format((float) $value, 8, '.', ''), '0'), '.');
        }

        return is_string($value) && preg_match('/^\d{1,18}(\.\d{1,12})?$/', trim($value)) === 1 ? trim($value) : null;
    }
}