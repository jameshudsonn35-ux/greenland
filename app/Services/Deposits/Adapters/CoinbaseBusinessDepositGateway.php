<?php

namespace App\Services\Deposits\Adapters;

use App\Enums\PaymentGatewayMode;
use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;
use Brick\Math\BigDecimal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

final class CoinbaseBusinessDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'crypto_invoice';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        // CDP API keys are signed per request and do not have sandbox/live prefixes.
    }

    public function assertReady(): void
    {
        $this->credential('key_id');
        $privateKey = openssl_pkey_get_private(str_replace('\\n', "\n", $this->secretKey()));

        if (! $privateKey instanceof OpenSSLAsymmetricKey) {
            throw DepositGatewayException::config('The Coinbase Business private key is invalid.');
        }

        $this->webhookSecret();

        if (parse_url((string) config('deposits.base_urls.crypto_invoice'), PHP_URL_HOST) !== 'business.coinbase.com') {
            throw DepositGatewayException::config('The Coinbase Business API base URL is invalid.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        $path = $this->path();
        $jwt = $this->jwt('POST', $path);

        try {
            $response = Http::baseUrl(rtrim((string) config('deposits.base_urls.crypto_invoice'), '/'))
                ->withToken($jwt)
                ->withHeaders(['X-Idempotency-Key' => $this->uuidV4()])
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->post($path, [
                    'amount' => $request->amount,
                    'currency' => $request->currency,
                    'description' => $request->description,
                    'metadata' => [
                        'deposit_reference' => $request->reference,
                        'deposit_uuid' => $request->depositUuid,
                    ],
                    'expiresAt' => now()->addMinutes(30)->toIso8601String(),
                ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Coinbase Business did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Coinbase Business had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Coinbase Business rejected the request ('.$response->status().').');
        }

        $id = $response->json('id');
        $url = $response->json('url');

        if (! is_string($id) || ! is_string($url)) {
            throw DepositGatewayException::ambiguous('Coinbase Business returned an unreadable checkout.');
        }

        return new InitResult($this->checkoutUrl($url), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (! is_string($providerTxId) || $providerTxId === '') {
            throw DepositGatewayException::ambiguous('Coinbase checkout ID is missing.');
        }

        $path = $this->path().'/'.rawurlencode($providerTxId);

        try {
            $response = Http::baseUrl(rtrim((string) config('deposits.base_urls.crypto_invoice'), '/'))
                ->withToken($this->jwt('GET', $path))
                ->acceptJson()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->get($path);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Coinbase Business did not answer in time.');
        }

        if ($response->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Coinbase Business refused our credentials.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw DepositGatewayException::ambiguous('Coinbase Business returned an unreadable answer ('.$response->status().').');
        }

        $data = (array) $response->json();
        $status = strtoupper((string) ($data['status'] ?? ''));
        $outcome = match ($status) {
            'COMPLETED' => PaymentOutcome::Success,
            'FAILED', 'EXPIRED', 'DEACTIVATED' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };
        $fiatAmount = $data['fiatAmount'] ?? null;
        $fiatCurrency = $data['fiatCurrency'] ?? null;
        $amount = is_numeric($fiatAmount) ? (string) BigDecimal::of((string) $fiatAmount) : (is_numeric($data['amount'] ?? null) ? (string) $data['amount'] : null);
        $currency = is_string($fiatCurrency) ? strtoupper($fiatCurrency) : (is_string($data['currency'] ?? null) ? strtoupper($data['currency']) : null);

        return new VerifiedPayment(
            $outcome,
            is_string(data_get($data, 'metadata.deposit_reference')) ? data_get($data, 'metadata.deposit_reference') : $reference,
            $amount,
            $currency,
            $providerTxId,
            $status,
        );
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $signature = $this->header($headers, 'x-webhook-signature');
        $parts = [];

        foreach (explode(',', $signature) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? '';
        $headerNames = $parts['h'] ?? '';
        $signatureValue = $parts['v1'] ?? '';

        if ($timestamp === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300 || $headerNames === '' || $signatureValue === '') {
            throw DepositGatewayException::signature();
        }

        $headerValues = [];

        foreach (explode(' ', $headerNames) as $headerName) {
            $headerValues[] = $this->header($headers, strtolower($headerName));
        }

        $signedPayload = $timestamp.'.'.$headerNames.'.'.implode('.', $headerValues).'.'.$rawBody;
        $expected = hash_hmac('sha256', $signedPayload, $this->webhookSecret());

        if (! hash_equals($expected, strtolower($signatureValue))) {
            throw DepositGatewayException::signature();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = (string) ($payload['eventType'] ?? '');
        $id = is_string($payload['id'] ?? null) ? $payload['id'] : null;
        $reference = data_get($payload, 'metadata.deposit_reference');
        $relevant = in_array($type, [
            'checkout.payment.success',
            'checkout.payment.failed',
            'checkout.payment.expired',
        ], true);
        $eventId = implode(':', array_filter([
            $id,
            $type,
            is_string($payload['updatedAt'] ?? null) ? $payload['updatedAt'] : hash('sha256', $rawBody),
        ]));

        return new WebhookEvent(
            mb_substr($eventId, 0, 150),
            $type,
            $relevant && is_string($reference) ? $reference : null,
            $id,
        );
    }

    private function jwt(string $method, string $path): string
    {
        $keyName = $this->credential('key_id');
        $privateKeyPem = str_replace('\\n', "\n", $this->secretKey());
        $privateKey = openssl_pkey_get_private($privateKeyPem);

        if (! $privateKey instanceof OpenSSLAsymmetricKey) {
            throw DepositGatewayException::config('The Coinbase Business private key is invalid.');
        }

        $now = time();
        $header = [
            'alg' => 'ES256',
            'kid' => $keyName,
            'nonce' => bin2hex(random_bytes(16)),
            'typ' => 'JWT',
        ];
        $payload = [
            'sub' => $keyName,
            'iss' => 'cdp',
            'nbf' => $now,
            'exp' => $now + 120,
            'uri' => strtoupper($method).' business.coinbase.com'.$path,
        ];
        $message = $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR)).'.'.$this->base64Url(json_encode($payload, JSON_THROW_ON_ERROR));

        if (! openssl_sign($message, $derSignature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw DepositGatewayException::config('Coinbase Business could not sign the API request.');
        }

        return $message.'.'.$this->base64Url($this->derSignatureToRaw($derSignature));
    }

    private function derSignatureToRaw(string $signature): string
    {
        $offset = 2;

        if (ord($signature[1]) > 0x80) {
            $offset = 2 + (ord($signature[1]) & 0x7f);
        }

        if (ord($signature[$offset]) !== 0x02) {
            throw DepositGatewayException::config('Coinbase Business returned an invalid signing result.');
        }

        $rLength = ord($signature[$offset + 1]);
        $r = substr($signature, $offset + 2, $rLength);
        $offset += 2 + $rLength;

        if (ord($signature[$offset]) !== 0x02) {
            throw DepositGatewayException::config('Coinbase Business returned an invalid signing result.');
        }

        $sLength = ord($signature[$offset + 1]);
        $s = substr($signature, $offset + 2, $sLength);
        $r = ltrim($r, "\0");
        $s = ltrim($s, "\0");

        if (strlen($r) > 32 || strlen($s) > 32) {
            throw DepositGatewayException::config('Coinbase Business returned an invalid signing result.');
        }

        return str_pad($r, 32, "\0", STR_PAD_LEFT).str_pad($s, 32, "\0", STR_PAD_LEFT);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function path(): string
    {
        return $this->gateway->mode === PaymentGatewayMode::Sandbox
            ? '/sandbox/api/v1/checkouts'
            : '/api/v1/checkouts';
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }
}
