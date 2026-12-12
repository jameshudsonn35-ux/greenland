<?php

namespace App\Services\Providers\Proxies\Adapters;

use App\Enums\ProxyAuthMethod;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyProtocol;
use App\Enums\ProxyProvisionOutcome;
use App\Enums\ProxyType;
use App\Services\Providers\Proxies\Contracts\ProxyProvider;
use App\Services\Providers\Proxies\Data\ProxyCredentialData;
use App\Services\Providers\Proxies\Data\ProxyProviderCapabilities;
use App\Services\Providers\Proxies\Data\ProxyProvisionRequest;
use App\Services\Providers\Proxies\Data\ProxyProvisionResult;
use App\Services\Providers\Proxies\Data\ProxyUsageResult;
use App\Services\Providers\Proxies\ProxyApiSettings;
use App\Services\Providers\Proxies\ProxyProviderException;
use Brick\Math\BigDecimal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * IPRoyal residential API (https://resi-api.iproyal.com/v1, Authorization: Bearer).
 * One sub-user per customer order; traffic is taken from the main account's pool and returned on delete.
 * Verified against IPRoyal's sub-user documentation: create, get, list(search), give-traffic, delete.
 * Not implemented: suspend/resume and credential rotation (no verified endpoint).
 */
final class IproyalResidentialAdapter implements ProxyProvider
{
    public function __construct(private readonly ProxyApiSettings $settings) {}

    public function capabilities(): ProxyProviderCapabilities
    {
        return new ProxyProviderCapabilities(
            supportsCatalog: false,
            supportsUsage: true,
            supportsTopUp: true,
            supportsSuspend: false,
            supportsTermination: true,
            supportsLookup: true,
            minUsagePollSeconds: 60,
            proxyTypes: [ProxyType::Residential],
            pricingModels: [ProxyPricingModel::PerGb],
            protocols: [ProxyProtocol::Http],
            authMethods: [ProxyAuthMethod::UsernamePassword],
        );
    }

    public function healthCheck(): bool
    {
        try {
            return $this->client()->get('/residential-subusers', ['page' => 1, 'per_page' => 1])->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function provision(ProxyProvisionRequest $request): ProxyProvisionResult
    {
        $client = $this->client(); // may throw "not configured" before anything is sent

        $payload = [
            'username' => $request->username(),
            'password' => $request->password(),
            'traffic' => BigDecimal::of($request->quantity)->toFloat(), // GB, IPRoyal expects a float
        ];

        try {
            $response = $client->post('/residential-subusers', $payload);
        } catch (Throwable) {
            return $this->confirmByLookup($request);
        }

        return $this->interpretCreate($response, $request);
    }

    public function usage(string $providerRef): ProxyUsageResult
    {
        $response = $this->send(
            fn () => $this->client(retryReads: true)->get('/residential-subusers/'.rawurlencode($providerRef)),
            retrySafe: true,
        );

        if (! $response->successful()) {
            throw $this->failureFor($response, retrySafe: true);
        }

        $data = $response->json();

        if (! is_array($data) || ! is_numeric($data['traffic_used'] ?? null) || ! is_numeric($data['traffic_available'] ?? null)) {
            throw new ProxyProviderException('unexpected_response', false);
        }

        return new ProxyUsageResult(
            usedGb: $this->gb($data['traffic_used']),
            remainingGb: $this->gb($data['traffic_available']),
            rawStatus: 'ok',
        );
    }

    public function topUp(string $providerRef, string $quantity): void
    {
        $response = $this->send(
            fn () => $this->client()->post(
                '/residential-subusers/'.rawurlencode($providerRef).'/give-traffic',
                ['amount' => BigDecimal::of($quantity)->toFloat()],
            ),
            retrySafe: false, // a timeout may or may not have added the traffic: never retry blindly
        );

        if (! $response->successful()) {
            throw $this->failureFor($response, retrySafe: false);
        }
    }

    public function suspend(string $providerRef): void
    {
        throw ProxyProviderException::unsupported('suspend');
    }

    public function resume(string $providerRef): void
    {
        throw ProxyProviderException::unsupported('resume');
    }

    public function terminate(string $providerRef): void
    {
        $response = $this->send(
            fn () => $this->client()->delete('/residential-subusers/'.rawurlencode($providerRef)),
            retrySafe: true, // deleting twice is harmless
        );

        if ($response->successful() || $response->status() === 404) {
            return; // already gone counts as done
        }

        throw $this->failureFor($response, retrySafe: true);
    }

    private function interpretCreate(Response $response, ProxyProvisionRequest $request): ProxyProvisionResult
    {
        $status = $response->status();

        if ($response->successful()) {
            $hash = $response->json('hash');

            if (! is_string($hash) || $hash === '') {
                return $this->confirmByLookup($request); // 2xx but unreadable: do not guess
            }

            return $this->allocated($hash, $request->username(), $request->password());
        }

        if ($status === 401 || $status === 403) {
            return ProxyProvisionResult::failed(ProxyProvisionOutcome::Rejected, 'provider_auth_failed', "http_{$status}");
        }

        if ($status === 429) {
            return ProxyProvisionResult::failed(ProxyProvisionOutcome::Rejected, 'provider_rate_limited', 'http_429');
        }

        if ($status >= 400 && $status < 500 && $status !== 408) {
            return ProxyProvisionResult::failed(ProxyProvisionOutcome::Rejected, 'provider_rejected', "http_{$status}");
        }

        return $this->confirmByLookup($request); // 408 or 5xx: we do not know whether it was created
    }

    /**
     * An unclear create is resolved only by proof: the sub-user (found by our deterministic username)
     * must exist with the password we generated. Anything else stays ambiguous for manual review.
     */
    private function confirmByLookup(ProxyProvisionRequest $request): ProxyProvisionResult
    {
        try {
            $found = $this->findSubUser($request->username());
        } catch (Throwable) {
            return ProxyProvisionResult::ambiguous('provider_unreachable');
        }

        if ($found === null) {
            return ProxyProvisionResult::ambiguous('not_confirmed');
        }

        if (($found['password'] ?? null) !== $request->password()) {
            return ProxyProvisionResult::ambiguous('foreign_sub_user');
        }

        return $this->allocated((string) $found['hash'], $request->username(), $request->password());
    }

    /** @return array<string, mixed>|null */
    private function findSubUser(string $username): ?array
    {
        $response = $this->client(retryReads: true)->get('/residential-subusers', [
            'page' => 1,
            'per_page' => 10,
            'search' => $username,
        ]);

        if (! $response->successful()) {
            throw ProxyProviderException::transport('lookup_failed');
        }

        foreach ((array) $response->json('data', []) as $item) {
            if (is_array($item)
                && ($item['username'] ?? null) === $username
                && is_string($item['hash'] ?? null)
                && $item['hash'] !== '') {
                return $item;
            }
        }

        return null;
    }

    private function allocated(string $hash, string $username, string $password): ProxyProvisionResult
    {
        $credential = new ProxyCredentialData(
            protocol: ProxyProtocol::Http,
            host: (string) $this->settings->option('gateway_host', 'geo.iproyal.com'),
            port: (int) $this->settings->option('gateway_port', 12321),
            username: $username,
            password: $password,
            label: 'Residential',
            hints: [
                'country' => 'Append _country-<two-letter code> to your password to choose a country, for example _country-us.',
            ],
        );

        return ProxyProvisionResult::allocated(credentials: [$credential], providerUserRef: $hash, rawStatus: 'created');
    }

    private function client(bool $retryReads = false): PendingRequest
    {
        $timeout = max(1, (int) config('proxies.http_timeout_seconds', 20));

        $request = Http::baseUrl(rtrim((string) $this->settings->baseUrl, '/'))
            ->withToken($this->settings->credential('api_token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(min(10, $timeout))
            ->timeout($timeout);

        return $retryReads
            ? $request->retry(2, 250, fn (Throwable $e) => $e instanceof ConnectionException, throw: false)
            : $request;
    }

    private function send(callable $call, bool $retrySafe): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            throw $retrySafe
                ? ProxyProviderException::transport('connection_failed')
                : new ProxyProviderException('ambiguous_response', false);
        }
    }

    private function failureFor(Response $response, bool $retrySafe): ProxyProviderException
    {
        $status = $response->status();

        return match (true) {
            $status === 404 => new ProxyProviderException('not_found', false),
            $status === 401 || $status === 403 => new ProxyProviderException('provider_auth_failed', false),
            $status === 429 => new ProxyProviderException('provider_rate_limited', true), // request was not processed
            $status === 408 || $status >= 500 => $retrySafe
                ? new ProxyProviderException('provider_unavailable', true)
                : new ProxyProviderException('ambiguous_response', false),
            default => new ProxyProviderException('provider_rejected', false),
        };
    }

    private function gb(mixed $value): string
    {
        return number_format((float) $value, 9, '.', '');
    }
}
