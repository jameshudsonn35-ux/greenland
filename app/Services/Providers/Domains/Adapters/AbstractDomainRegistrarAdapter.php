<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Models\ProviderAccount;
use App\Services\Providers\Domains\Contracts\DomainRegistrar;
use App\Services\Providers\Domains\Data\DomainAvailabilityResult;
use App\Services\Providers\Domains\DomainAvailabilityException;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class AbstractDomainRegistrarAdapter implements DomainRegistrar
{
    public function __construct(
        protected readonly ProviderAccount $account,
        protected readonly ProviderCredentials $credentials,
    ) {}

    /** @return list<string> */
    abstract public function requiredCredentials(): array;

    protected function credential(string $name): string
    {
        try {
            return $this->credentials->get($this->account, $name);
        } catch (RuntimeException) {
            throw $this->failure('credentials_missing');
        }
    }

    protected function http(): PendingRequest
    {
        $timeout = max(1, (int) config('domains.http_timeout_seconds', 20));

        return Http::connectTimeout(min(5, $timeout))
            ->timeout($timeout);
    }

    protected function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw $this->failure('provider_timeout');
        }

        if (! $response instanceof Response) {
            throw $this->failure('invalid_provider_response');
        }

        if (! $response->successful()) {
            $code = match ($response->status()) {
                401, 403 => 'provider_authentication_failed',
                429 => 'provider_rate_limited',
                default => 'provider_http_'.$response->status(),
            };

            throw $this->failure($code);
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw $this->failure('invalid_provider_response');
        }

        return $json;
    }

    /**
     * @param  list<string>  $domains
     * @param  array<string, mixed>  $results
     * @return array<string, DomainAvailabilityResult>
     */
    protected function complete(array $domains, array $results): array
    {
        foreach ($domains as $domain) {
            if (! ($results[$domain] ?? null) instanceof DomainAvailabilityResult) {
                throw $this->failure('incomplete_provider_response');
            }
        }

        return array_intersect_key($results, array_flip($domains));
    }

    protected function boolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) && in_array($value, [0, 1], true)) {
            return $value === 1;
        }

        if (is_string($value)) {
            return match (mb_strtolower(trim($value))) {
                'true', 'yes', '1', 'available' => true,
                'false', 'no', '0', 'unavailable', 'taken' => false,
                default => null,
            };
        }

        return null;
    }

    protected function price(mixed $value): ?string
    {
        return is_scalar($value) && is_numeric($value) ? (string) $value : null;
    }

    protected function failure(string $code): DomainAvailabilityException
    {
        return new DomainAvailabilityException($code, $this->account->provider->slug);
    }
}
