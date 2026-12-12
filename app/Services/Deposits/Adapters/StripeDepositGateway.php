<?php

namespace App\Services\Deposits\Adapters;

use App\Enums\PaymentGatewayMode;
use App\Models\Currency;
use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;
use Brick\Math\BigDecimal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class StripeDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'stripe';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        $test = str_starts_with($key, 'sk_test_');
        $live = str_starts_with($key, 'sk_live_');

        if ((! $test && ! $live)
            || ($this->gateway->mode === PaymentGatewayMode::Production && ! $live)
            || ($this->gateway->mode === PaymentGatewayMode::Sandbox && ! $test)) {
            throw DepositGatewayException::config('The Stripe secret key does not match the gateway mode.');
        }
    }

    public function assertReady(): void
    {
        $this->secretKey();
        $this->webhookSecret();

        $baseUrl = (string) config('deposits.base_urls.stripe');

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($baseUrl, PHP_URL_HOST) !== 'api.stripe.com') {
            throw DepositGatewayException::config('The Stripe API base URL is invalid.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        $key = $this->secretKey();

        try {
            $response = Http::baseUrl(rtrim((string) config('deposits.base_urls.stripe'), '/'))
                ->withBasicAuth($key, '')
                ->acceptJson()
                ->asForm()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->post('/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'client_reference_id' => $request->reference,
                    'customer_email' => $request->email,
                    'success_url' => $request->callbackUrl.'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => $request->callbackUrl,
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($request->currency),
                            'unit_amount' => (int) $request->minor,
                            'product_data' => ['name' => $request->description],
                        ],
                    ]],
                    'metadata' => [
                        'deposit_reference' => $request->reference,
                        'deposit_uuid' => $request->depositUuid,
                    ],
                ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Stripe did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Stripe had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Stripe rejected the request ('.$response->status().').');
        }

        $id = $response->json('id');
        $url = $response->json('url');

        if (! is_string($id) || ! is_string($url)) {
            throw DepositGatewayException::ambiguous('Stripe returned an unreadable checkout session.');
        }

        return new InitResult($this->checkoutUrl($url), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (! is_string($providerTxId) || ! str_starts_with($providerTxId, 'cs_')) {
            throw DepositGatewayException::ambiguous('Stripe checkout session ID is missing.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('deposits.base_urls.stripe'), '/'))
                ->withBasicAuth($this->secretKey(), '')
                ->acceptJson()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->get('/v1/checkout/sessions/'.rawurlencode($providerTxId));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Stripe did not answer in time.');
        }

        if ($response->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Stripe refused our credentials.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw DepositGatewayException::ambiguous('Stripe returned an unreadable answer ('.$response->status().').');
        }

        $data = (array) $response->json();
        $status = (string) ($data['payment_status'] ?? $data['status'] ?? '');
        $outcome = match ($status) {
            'paid' => PaymentOutcome::Success,
            'unpaid' => ($data['status'] ?? '') === 'expired' ? PaymentOutcome::Failed : PaymentOutcome::Pending,
            default => PaymentOutcome::Pending,
        };
        $currency = isset($data['currency']) ? strtoupper((string) $data['currency']) : null;
        $decimals = $currency === null
            ? null
            : Currency::query()->where('code', $currency)->value('decimal_places');
        $amount = isset($data['amount_total']) && is_numeric($data['amount_total']) && is_numeric($decimals)
            ? $this->majorAmount((string) $data['amount_total'], (int) $decimals)
            : null;
        $metadataReference = data_get($data, 'metadata.deposit_reference');
        $paymentReference = is_string($data['client_reference_id'] ?? null)
            ? $data['client_reference_id']
            : (is_string($metadataReference) ? $metadataReference : $reference);

        return new VerifiedPayment($outcome, $paymentReference, $amount, $currency, $providerTxId, $status);
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $signatureHeader = $this->header($headers, 'stripe-signature');
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || abs(time() - $timestamp) > 300 || $signatures === []) {
            throw DepositGatewayException::signature();
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $this->webhookSecret());
        $valid = false;

        foreach ($signatures as $signature) {
            $valid = $valid || hash_equals($expected, $signature);
        }

        if (! $valid) {
            throw DepositGatewayException::signature();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = (string) ($payload['type'] ?? '');
        $object = (array) data_get($payload, 'data.object', []);
        $eventId = (string) ($payload['id'] ?? hash('sha256', $rawBody));
        $sessionId = is_string($object['id'] ?? null) ? $object['id'] : null;
        $reference = in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
            ? (is_string($object['client_reference_id'] ?? null)
                ? $object['client_reference_id']
                : (is_string(data_get($object, 'metadata.deposit_reference')) ? data_get($object, 'metadata.deposit_reference') : null))
            : null;

        return new WebhookEvent($eventId, $type, $reference, $sessionId);
    }

    private function majorAmount(string $minor, int $decimals): string
    {
        return (string) BigDecimal::of($minor)
            ->dividedBy(BigDecimal::of(10)->power(max(0, $decimals)), 8);
    }
}
