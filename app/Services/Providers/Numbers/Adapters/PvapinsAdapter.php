<?php

namespace App\Services\Providers\Numbers\Adapters;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberPurchaseOutcome;
use App\Exceptions\NumberProviderException;
use App\Models\ProviderAccount;
use App\Services\Providers\Numbers\Contracts\TemporaryNumberProvider;
use App\Services\Providers\Numbers\Data\NumberProviderCapabilities;
use App\Services\Providers\Numbers\Data\NumberProviderMessage;
use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;
use App\Services\Providers\Numbers\Data\NumberPurchaseResult;
use App\Services\Providers\Numbers\Data\NumberStatusResult;
use App\Services\Providers\ProviderCredentials;
use Brick\Math\BigDecimal;
use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * PVAPins REST API v1 (https://pvapins.com/api_integrate).
 * Documented facts this relies on: X-API-Key header, POST /api/v1/orders with Idempotency-Key,
 * GET /api/v1/orders/{id} polling, no webhooks, no cancel endpoint, USD prices, 20-minute orders.
 * The API key is read through ProviderCredentials and only ever sent as a header.
 */
final class PvapinsAdapter implements TemporaryNumberProvider
{
    public function __construct(
        private readonly ProviderAccount $account,
        private readonly ProviderCredentials $credentials,
    ) {}

    public function capabilities(): NumberProviderCapabilities
    {
        return new NumberProviderCapabilities(
            supportsActivations: true,
            supportsRentals: false,
            supportsWebhooks: false,
            minimumPollIntervalSeconds: 3,
        );
    }

    public function purchaseActivation(NumberPurchaseRequest $request): NumberPurchaseResult
    {
        $country = strtoupper($request->providerCountryCode ?: $request->countryCode);
        $service = $request->providerServiceCode ?: $request->serviceCode;
        $operator = $this->operatorId($request->providerOperatorCode);

        try {
            $client = $this->client();
        } catch (RuntimeException) {
            return NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'provider_not_configured');
        }

        // The API has no max-price parameter and charges its own price, so check the live price first.
        if ($request->maximumProviderCost !== null) {
            $blocked = $this->priceGuard($country, $service, $operator, $request->maximumProviderCost);

            if ($blocked !== null) {
                return $blocked;
            }
        }

        $body = ['country' => $country, 'service' => $service];

        if ($operator !== null) {
            $body['operator'] = $operator;
        }

        try {
            $response = $client->withHeaders(['Idempotency-Key' => $request->idempotencyKey])->post('/api/v1/orders', $body);
        } catch (ConnectionException) {
            return NumberPurchaseResult::ambiguous('provider_timeout'); // we do not know whether it was accepted
        } catch (Throwable) {
            return NumberPurchaseResult::ambiguous('provider_unexpected');
        }

        return $this->interpretPurchase($response);
    }

    public function activationStatus(string $providerActivationRef): NumberStatusResult
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $providerActivationRef) !== 1) {
            throw new NumberProviderException('bad_reference', false);
        }

        try {
            $response = $this->client()->get('/api/v1/orders/'.rawurlencode($providerActivationRef));
        } catch (ConnectionException) {
            throw new NumberProviderException('provider_timeout', true);
        } catch (RuntimeException) {
            throw new NumberProviderException('provider_not_configured', false);
        }

        if ($response->status() === 404) {
            return new NumberStatusResult(safeErrorCode: 'not_found');
        }

        if (! $response->successful()) {
            throw new NumberProviderException('provider_http_'.$response->status(), $response->status() === 429 || $response->status() >= 500);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $raw = strtolower((string) ($json['status'] ?? ''));
        $otp = $this->string($json['otpCode'] ?? null);

        $messages = $otp === null ? [] : [new NumberProviderMessage(
            providerMessageRef: 'pvapins:'.$providerActivationRef.':'.$otp,
            sender: null,
            body: null, // the provider only returns the code, not the full SMS
            code: $otp,
            receivedAt: $this->date($json['completedAt'] ?? null) ?? new DateTimeImmutable,
        )];

        $status = match ($raw) {
            'active' => NumberActivationStatus::WaitingForSms,
            'completed' => $otp !== null ? NumberActivationStatus::SmsReceived : null,
            'expired' => NumberActivationStatus::Expired,
            'cancelled' => NumberActivationStatus::Cancelled,
            default => null, // pending or unknown: keep polling, do not guess
        };

        return new NumberStatusResult(
            activationStatus: $status,
            providerRawStatus: $raw !== '' ? $raw : null,
            phoneNumber: $this->string($json['phoneNumber'] ?? null),
            expiresAt: $this->date($json['expiresAt'] ?? null),
            messages: $messages,
            safeErrorCode: in_array($raw, ['active', 'completed', 'expired', 'cancelled', 'pending'], true) ? null : 'unknown_status',
        );
    }

    /** PVAPins REST v1 documents no cancel endpoint. */
    public function cancelActivation(string $providerActivationRef): NumberStatusResult
    {
        throw new NumberProviderException('cancel_unsupported', false);
    }

    public function requestAnotherSms(string $providerActivationRef): NumberStatusResult
    {
        throw new NumberProviderException('retry_unsupported', false);
    }

    /**
     * Catalog helpers for numbers:sync-pvapins.
     *
     * @return list<array{code:string, name:string}>
     */
    public function services(): array
    {
        $json = $this->getJson('/api/v1/services');

        return collect($json['services'] ?? [])
            ->filter(fn ($row) => is_array($row) && isset($row['code'], $row['name']))
            ->map(fn (array $row): array => ['code' => (string) $row['code'], 'name' => (string) $row['name']])
            ->values()
            ->all();
    }

    /** @return list<array{operator:int, price:string, count:?int}> */
    public function operators(string $country, string $service): array
    {
        $json = $this->getJson('/api/v1/operators', ['country' => strtoupper($country), 'service' => $service]);

        return collect($json['operators'] ?? [])
            ->filter(fn ($row) => is_array($row) && isset($row['operator'], $row['price']) && is_numeric($row['price']))
            ->map(fn (array $row): array => [
                'operator' => (int) $row['operator'],
                'price' => number_format((float) $row['price'], 6, '.', ''),
                'count' => isset($row['count']) && is_numeric($row['count']) ? (int) $row['count'] : null, // null = unknown, not zero
            ])
            ->values()
            ->all();
    }

    /* ───────────── internals ───────────── */

    private function client(): PendingRequest
    {
        $key = $this->credentials->get($this->account, 'api_key');
        $base = rtrim((string) config('numbers.providers.pvapins.base_url', 'https://api.pvapins.com'), '/');

        if (! str_starts_with($base, 'https://')) {
            throw new RuntimeException('The provider base URL must use HTTPS.');
        }

        return Http::baseUrl($base)
            ->withHeaders(['X-API-Key' => $key])
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('numbers.providers.pvapins.connect_timeout', 5))
            ->timeout((int) config('numbers.providers.pvapins.timeout', 15));
    }

    /** @return array<string, mixed> */
    private function getJson(string $path, array $query = []): array
    {
        try {
            $response = $this->client()->get($path, $query);
        } catch (ConnectionException) {
            throw new NumberProviderException('provider_timeout', true);
        } catch (RuntimeException) {
            throw new NumberProviderException('provider_not_configured', false);
        }

        if ($response->status() === 404) {
            return [];
        }

        if (! $response->successful()) {
            throw new NumberProviderException('provider_http_'.$response->status(), $response->status() === 429 || $response->status() >= 500);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function priceGuard(string $country, string $service, ?int $operator, string $max): ?NumberPurchaseResult
    {
        try {
            if ($operator !== null) {
                $res = $this->client()->get('/api/v1/operators', ['country' => $country, 'service' => $service]);
                $live = null;

                foreach ((array) $res->json('operators', []) as $row) {
                    if (is_array($row) && (int) ($row['operator'] ?? -1) === $operator) {
                        $live = $row['price'] ?? null;
                        break;
                    }
                }
            } else {
                $res = $this->client()->get('/api/v1/numbers', ['country' => $country, 'service' => $service]);
                $live = $res->json('price');
            }
        } catch (Throwable) {
            return NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'price_check_failed'); // nothing was ordered
        }

        if (! $res->ok()) {
            return NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'price_check_failed');
        }

        if (! is_numeric($live)) {
            return NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'price_unavailable');
        }

        if (BigDecimal::of(number_format((float) $live, 6, '.', ''))->isGreaterThan(BigDecimal::of($max))) {
            return NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'price_changed');
        }

        return null;
    }

    private function interpretPurchase(Response $response): NumberPurchaseResult
    {
        $status = $response->status();
        $json = $response->json();
        $json = is_array($json) ? $json : [];
        $error = $json['error'] ?? null;
        $code = is_string($error) ? $error : null;

        if ($response->successful()) {
            $id = $this->string($json['id'] ?? null);
            $phone = $this->string($json['phoneNumber'] ?? null);
            $raw = strtolower((string) ($json['status'] ?? ''));

            if ($id === null || $phone === null || ! in_array($raw, ['active', 'pending'], true)) {
                return NumberPurchaseResult::ambiguous('malformed_success'); // money may have moved: never assume
            }

            $expires = $this->date($json['expiresAt'] ?? null);

            if ($expires === null && isset($json['expires_in']) && is_numeric($json['expires_in'])) {
                $expires = new DateTimeImmutable('+'.max(60, (int) $json['expires_in']).' seconds');
            }

            return new NumberPurchaseResult(
                outcome: NumberPurchaseOutcome::Allocated,
                providerReference: $id,
                phoneNumber: $phone,
                providerCost: is_numeric($json['price'] ?? null) ? number_format((float) $json['price'], 6, '.', '') : null,
                providerCostCurrency: 'USD', // the API prices in USD
                expiresAt: $expires,
                providerRawStatus: $raw,
            );
        }

        return match (true) {
            $status === 400 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'bad_request'),
            $status === 401 || $status === 403 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'provider_auth'),
            $status === 402 => NumberPurchaseResult::failed(NumberPurchaseOutcome::InsufficientProviderBalance, 'no_balance'),
            $status === 404 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, $this->safeCode($code) ?? 'not_found'),
            $status === 409 && $code === 'NO_NUMBERS' => NumberPurchaseResult::failed(NumberPurchaseOutcome::NoStock, 'no_numbers'),
            $status === 409 => NumberPurchaseResult::ambiguous('in_flight'), // same key still being placed: do not send a new order
            $status === 422 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'validation'),
            $status === 429 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'rate_limited'),
            $status === 503 => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'supplier_disabled'),
            $status >= 500 => NumberPurchaseResult::ambiguous($status === 502 ? 'supplier_error' : 'provider_http_'.$status),
            default => NumberPurchaseResult::failed(NumberPurchaseOutcome::Rejected, 'provider_http_'.$status),
        };
    }

    private function operatorId(?string $code): ?int
    {
        return $code !== null && ctype_digit($code) ? (int) $code : null;
    }

    private function string(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function safeCode(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }

        $clean = substr((string) preg_replace('/[^a-z0-9_]/', '', strtolower($code)), 0, 60);

        return $clean === '' ? null : $clean;
    }
}