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

final class CheckoutComDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'checkout_com';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        $test = str_starts_with($key, 'sk_test_');
        $live = str_starts_with($key, 'sk_') && ! $test;

        if ((! $test && ! $live)
            || ($this->gateway->mode === PaymentGatewayMode::Production && ! $live)
            || ($this->gateway->mode === PaymentGatewayMode::Sandbox && ! $test)) {
            throw DepositGatewayException::config('The Checkout.com secret key does not match the gateway mode.');
        }
    }

    public function assertReady(): void
    {
        $this->secretKey();
        $this->webhookSecret();

        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';
        $baseUrl = (string) config('deposits.base_urls.checkout_com.'.$mode);
        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        $allowedHost = $host === 'api.checkout.com'
            || $host === 'api.sandbox.checkout.com'
            || str_ends_with($host, '.api.checkout.com')
            || str_ends_with($host, '.api.sandbox.checkout.com');
        $sandbox = $this->gateway->mode === PaymentGatewayMode::Sandbox;
        $sandboxHost = $host === 'api.sandbox.checkout.com' || str_ends_with($host, '.api.sandbox.checkout.com');

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https' || ! $allowedHost || $sandbox !== $sandboxHost) {
            throw DepositGatewayException::config('The Checkout.com API base URL is missing or invalid for this account.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        if (! is_string($request->countryCode) || preg_match('/^[A-Za-z]{2}$/', $request->countryCode) !== 1) {
            throw DepositGatewayException::rejected('Add your country to use Checkout.com.');
        }

        try {
            $response = $this->request()
                ->withHeaders(['Cko-Idempotency-Key' => $request->reference])
                ->post('/hosted-payments', [
                'amount' => (int) $request->minor,
                'currency' => $request->currency,
                'reference' => $request->reference,
                'description' => $request->description,
                'payment_type' => 'Regular',
                'customer' => ['email' => $request->email, 'name' => $request->name],
                'billing' => ['address' => ['country' => strtoupper($request->countryCode)]],
                'success_url' => $request->callbackUrl,
                'cancel_url' => $request->callbackUrl,
                'failure_url' => $request->callbackUrl,
            ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Checkout.com did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Checkout.com had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Checkout.com rejected the request ('.$response->status().').');
        }

        $id = $response->json('id');
        $url = $response->json('redirect_link') ?? data_get($response->json(), '_links.redirect.href');

        if (! is_string($id) || ! is_string($url)) {
            throw DepositGatewayException::ambiguous('Checkout.com returned an unreadable hosted payment session.');
        }

        return new InitResult($this->checkoutUrl($url), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (! is_string($providerTxId) || $providerTxId === '') {
            throw DepositGatewayException::ambiguous('Checkout.com hosted payment ID is missing.');
        }

        try {
            $session = $this->request()->get('/hosted-payments/'.rawurlencode($providerTxId));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Checkout.com did not answer in time.');
        }

        if ($session->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        if (in_array($session->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Checkout.com refused our credentials.');
        }

        if (! $session->successful() || ! is_array($session->json())) {
            throw DepositGatewayException::ambiguous('Checkout.com returned an unreadable hosted payment ('.$session->status().').');
        }

        $sessionData = (array) $session->json();
        $paymentId = $sessionData['payment_id'] ?? data_get($sessionData, '_links.payment.href');

        if (is_string($paymentId) && str_contains($paymentId, '/')) {
            $paymentId = basename(parse_url($paymentId, PHP_URL_PATH) ?: '');
        }

        if (! is_string($paymentId) || $paymentId === '') {
            $sessionStatus = strtolower((string) ($sessionData['status'] ?? ''));
            $outcome = in_array($sessionStatus, ['payment declined', 'payment expired', 'payment cancelled'], true)
                ? PaymentOutcome::Failed
                : PaymentOutcome::Pending;

            return new VerifiedPayment($outcome, $reference, null, null, $providerTxId, $sessionStatus);
        }

        try {
            $payment = $this->request()->get('/payments/'.rawurlencode($paymentId));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Checkout.com did not answer in time while verifying the payment.');
        }

        if (! $payment->successful() || ! is_array($payment->json())) {
            throw DepositGatewayException::ambiguous('Checkout.com could not verify the payment ('.$payment->status().').');
        }

        $paymentData = (array) $payment->json();
        $status = strtolower((string) ($paymentData['status'] ?? ''));
        $outcome = match ($status) {
            'captured', 'paid' => PaymentOutcome::Success,
            'declined', 'voided', 'canceled', 'cancelled' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };
        $currency = is_string($paymentData['currency'] ?? null) ? strtoupper($paymentData['currency']) : null;
        $decimals = $currency === null ? null : Currency::query()->where('code', $currency)->value('decimal_places');
        $amount = is_numeric($paymentData['amount'] ?? null) && is_numeric($decimals)
            ? (string) BigDecimal::of((string) $paymentData['amount'])->dividedBy(BigDecimal::of(10)->power((int) $decimals), 8)
            : null;
        $paymentReference = is_string($paymentData['reference'] ?? null) ? $paymentData['reference'] : $reference;

        return new VerifiedPayment($outcome, $paymentReference, $amount, $currency, $paymentId, $status);
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $signature = strtolower($this->header($headers, 'cko-signature'));
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret());

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            throw DepositGatewayException::signature();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = (string) ($payload['type'] ?? $payload['event_type'] ?? '');
        $data = (array) ($payload['data'] ?? []);
        $reference = is_string($data['reference'] ?? null) ? $data['reference'] : null;
        $relevant = in_array($type, ['payment_captured', 'payment_approved', 'payment_declined'], true);

        return new WebhookEvent(
            mb_substr((string) ($payload['id'] ?? hash('sha256', $rawBody)), 0, 150),
            $type,
            $relevant ? $reference : null,
            null,
        );
    }

    private function request(): \Illuminate\Http\Client\PendingRequest
    {
        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';
        $baseUrl = rtrim((string) config('deposits.base_urls.checkout_com.'.$mode), '/');

        return Http::baseUrl($baseUrl)
            ->withHeaders(['Authorization' => $this->secretKey()])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }
}
