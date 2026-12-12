<?php

namespace App\Services\Deposits\Adapters;

use App\Models\PaymentGateway;
use App\Models\ProviderAccount;
use App\Services\Deposits\Contracts\DepositGateway;
use App\Services\Deposits\DepositGatewayException;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class AbstractDepositGateway implements DepositGateway
{
    public function __construct(
        protected readonly ProviderAccount $account,
        protected readonly PaymentGateway $gateway,
        protected readonly ProviderCredentials $credentials,
    ) {
    }

    abstract protected function driver(): string;

    abstract protected function assertKeyMatchesMode(string $key): void;

    protected function secretKey(): string
    {
        $key = $this->credential('secret_key');

        $this->assertKeyMatchesMode($key);

        return $key;
    }

    protected function credential(string $name): string
    {
        try {
            return $this->credentials->get($this->account, $name);
        } catch (RuntimeException) {
            throw DepositGatewayException::config('Gateway credentials are not configured.');
        }
    }

    protected function webhookSecret(): string
    {
        try {
            return $this->credentials->webhookSecret($this->account);
        } catch (RuntimeException) {
            throw DepositGatewayException::config('Gateway webhook secret is not configured.');
        }
    }

    protected function http(string $key): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('deposits.base_urls.' . $this->driver()), '/'))
            ->withToken($key)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }

    /** The user is only ever sent to a host that belongs to the gateway. */
    protected function checkoutUrl(mixed $url): string
    {
        $host = is_string($url) ? strtolower((string) parse_url($url, PHP_URL_HOST)) : '';
        $scheme = is_string($url) ? strtolower((string) parse_url($url, PHP_URL_SCHEME)) : '';

        foreach ((array) config('deposits.checkout_hosts.' . $this->driver(), []) as $allowed) {
            if ($scheme === 'https' && ($host === $allowed || str_ends_with($host, '.' . $allowed))) {
                return (string) $url;
            }
        }

        throw DepositGatewayException::ambiguous('The gateway returned an unexpected checkout address.');
    }

    /** @param array<string, string|array<int, string>> $headers */
    protected function header(array $headers, string $name): string
    {
        $value = $headers[strtolower($name)] ?? '';

        return trim(is_array($value) ? (string) ($value[0] ?? '') : (string) $value);
    }
}