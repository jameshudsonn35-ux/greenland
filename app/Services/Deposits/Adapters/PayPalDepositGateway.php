<?php

namespace App\Services\Deposits\Adapters;

use App\Enums\PaymentGatewayMode;
use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class PayPalDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'paypal';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        // PayPal credentials do not use a test/live prefix; the provider account mode selects the API host.
    }

    public function assertReady(): void
    {
        $this->credential('client_id');
        $this->secretKey();
        $this->credential('webhook_id');

        $baseUrl = $this->baseUrl();
        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        $sandbox = $this->gateway->mode === PaymentGatewayMode::Sandbox;

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || ($sandbox && $host !== 'api-m.sandbox.paypal.com')
            || (! $sandbox && $host !== 'api-m.paypal.com')) {
            throw DepositGatewayException::config('The PayPal API base URL does not match the gateway mode.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        $token = $this->accessToken();

        try {
            $response = $this->api($token)
                ->withHeaders(['PayPal-Request-Id' => $request->reference])
                ->post('/v2/checkout/orders', [
                    'intent' => 'CAPTURE',
                    'purchase_units' => [[
                        'reference_id' => $request->reference,
                        'invoice_id' => $request->reference,
                        'custom_id' => $request->reference,
                        'description' => $request->description,
                        'amount' => [
                            'currency_code' => $request->currency,
                            'value' => $request->amount,
                        ],
                    ]],
                    'application_context' => [
                        'return_url' => $request->callbackUrl,
                        'cancel_url' => $request->callbackUrl,
                        'user_action' => 'PAY_NOW',
                    ],
                ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('PayPal did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('PayPal had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('PayPal rejected the request ('.$response->status().').');
        }

        $id = $response->json('id');
        $approve = collect((array) $response->json('links', []))->first(
            fn (array $link): bool => ($link['rel'] ?? null) === 'approve' && is_string($link['href'] ?? null),
        );

        if (! is_string($id) || ! is_array($approve)) {
            throw DepositGatewayException::ambiguous('PayPal returned an unreadable checkout order.');
        }

        return new InitResult($this->checkoutUrl($approve['href']), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (! is_string($providerTxId) || $providerTxId === '') {
            throw DepositGatewayException::ambiguous('PayPal order ID is missing.');
        }

        $token = $this->accessToken();

        try {
            $response = $this->api($token)->get('/v2/checkout/orders/'.rawurlencode($providerTxId));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('PayPal did not answer in time.');
        }

        if ($response->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('PayPal refused our credentials.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw DepositGatewayException::ambiguous('PayPal returned an unreadable answer ('.$response->status().').');
        }

        $order = (array) $response->json();
        $status = strtoupper((string) ($order['status'] ?? ''));

        if ($status === 'APPROVED') {
            try {
                $response = $this->api($token)
                    ->withHeaders(['PayPal-Request-Id' => $reference.'-capture'])
                    ->post('/v2/checkout/orders/'.rawurlencode($providerTxId).'/capture');
            } catch (ConnectionException) {
                throw DepositGatewayException::ambiguous('PayPal did not answer in time while capturing the approved order.');
            }

            if (! $response->successful() || ! is_array($response->json())) {
                throw DepositGatewayException::ambiguous('PayPal could not confirm the approved order capture.');
            }

            $order = (array) $response->json();
            $status = strtoupper((string) ($order['status'] ?? ''));
        }

        $purchaseUnit = (array) data_get($order, 'purchase_units.0', []);
        $amount = data_get($purchaseUnit, 'amount.value');
        $currency = data_get($purchaseUnit, 'amount.currency_code');
        $purchaseReference = $purchaseUnit['custom_id'] ?? $purchaseUnit['invoice_id'] ?? $reference;
        $captures = (array) data_get($purchaseUnit, 'payments.captures', []);
        $captureCompleted = collect($captures)->contains(fn ($capture): bool => strtoupper((string) data_get($capture, 'status')) === 'COMPLETED');
        $outcome = $status === 'COMPLETED' && $captureCompleted
            ? PaymentOutcome::Success
            : (in_array($status, ['VOIDED', 'PAYER_ACTION_REQUIRED'], true) ? PaymentOutcome::Failed : PaymentOutcome::Pending);
        $captureId = data_get($purchaseUnit, 'payments.captures.0.id');

        return new VerifiedPayment(
            $outcome,
            is_string($purchaseReference) ? $purchaseReference : $reference,
            is_numeric($amount) ? (string) $amount : null,
            is_string($currency) ? strtoupper($currency) : null,
            is_string($captureId) ? $captureId : $providerTxId,
            $status,
        );
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $payload = json_decode($rawBody, true);

        if (! is_array($payload) || ! $this->verifyWebhookSignature($rawBody, $payload, $headers)) {
            throw DepositGatewayException::signature();
        }

        $type = (string) ($payload['event_type'] ?? '');
        $resource = (array) ($payload['resource'] ?? []);
        $unit = (array) data_get($resource, 'purchase_units.0', []);
        $reference = $unit['custom_id'] ?? $unit['invoice_id'] ?? $resource['invoice_id'] ?? $resource['custom_id'] ?? null;
        $relatedOrderId = data_get($resource, 'supplementary_data.related_ids.order_id');
        $providerTxId = $relatedOrderId ?? ($type === 'CHECKOUT.ORDER.APPROVED' ? ($resource['id'] ?? null) : null);
        $relevant = in_array($type, ['CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED'], true);

        return new WebhookEvent(
            mb_substr((string) ($payload['id'] ?? hash('sha256', $rawBody)), 0, 150),
            $type,
            $relevant && is_string($reference) ? $reference : null,
            is_string($providerTxId) ? $providerTxId : null,
        );
    }

    private function accessToken(): string
    {
        try {
            $response = Http::baseUrl($this->baseUrl())
                ->withBasicAuth($this->credential('client_id'), $this->secretKey())
                ->asForm()
                ->acceptJson()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('PayPal did not answer in time.');
        }

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw DepositGatewayException::config('PayPal could not authorize this account.');
        }

        return $response->json('access_token');
    }

    private function api(string $token): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }

    private function baseUrl(): string
    {
        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';

        return rtrim((string) config('deposits.base_urls.paypal.'.$mode), '/');
    }

    /** @param array<string, mixed> $payload
     *  @param array<string, string|array<int, string>> $headers */
    private function verifyWebhookSignature(string $rawBody, array $payload, array $headers): bool
    {
        $requiredHeaders = [
            'auth_algo' => 'paypal-auth-algo',
            'cert_url' => 'paypal-cert-url',
            'transmission_id' => 'paypal-transmission-id',
            'transmission_sig' => 'paypal-transmission-sig',
            'transmission_time' => 'paypal-transmission-time',
        ];
        $verification = [];

        foreach ($requiredHeaders as $field => $header) {
            $value = $this->header($headers, $header);

            if ($value === '') {
                return false;
            }

            $verification[$field] = $value;
        }

        $verification['webhook_id'] = $this->credential('webhook_id');
        $verification['webhook_event'] = $payload;

        try {
            $response = $this->api($this->accessToken())
                ->post('/v1/notifications/verify-webhook-signature', $verification);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('PayPal could not verify the webhook right now.');
        }

        if (! $response->successful()) {
            throw DepositGatewayException::ambiguous('PayPal could not verify the webhook ('.$response->status().').');
        }

        return $response->json('verification_status') === 'SUCCESS';
    }
}
