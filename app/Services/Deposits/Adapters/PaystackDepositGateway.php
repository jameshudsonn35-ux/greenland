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

final class PaystackDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'paystack';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        $test = str_starts_with($key, 'sk_test_');
        $live = str_starts_with($key, 'sk_live_');

        if (! $test && ! $live) {
            throw DepositGatewayException::config('The Paystack secret key is not valid.');
        }

        if ($this->gateway->mode === PaymentGatewayMode::Production && ! $live) {
            throw DepositGatewayException::config('A production gateway needs a live Paystack key.');
        }

        if ($this->gateway->mode === PaymentGatewayMode::Sandbox && ! $test) {
            throw DepositGatewayException::config('A sandbox gateway must use a test Paystack key.');
        }
    }

    public function assertReady(): void
    {
        $this->secretKey();
    }

    public function initialize(InitRequest $request): InitResult
    {
        if ($request->decimals !== 2) {
            throw DepositGatewayException::config('Paystack amounts need a 2-decimal currency.');
        }

        $key = $this->secretKey();

        try {
            $response = $this->http($key)->post('/transaction/initialize', [
                'email' => $request->email,
                'amount' => (int) $request->minor,
                'currency' => $request->currency,
                'reference' => $request->reference,
                'callback_url' => $request->callbackUrl,
                'metadata' => ['deposit' => $request->depositUuid],
            ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Paystack did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Paystack had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Paystack rejected the request ('.$response->status().').');
        }

        if ($response->json('status') !== true) {
            throw DepositGatewayException::ambiguous('Paystack returned an unreadable answer.');
        }

        return new InitResult($this->checkoutUrl($response->json('data.authorization_url')));
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        $key = $this->secretKey();

        try {
            $response = $this->http($key)->get('/transaction/verify/'.rawurlencode($reference));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Paystack did not answer in time.');
        }

        if ($response->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, null, 'not_found');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Paystack refused our credentials.');
        }

        if (! $response->successful() || $response->json('status') !== true || ! is_array($response->json('data'))) {
            throw DepositGatewayException::ambiguous('Paystack returned an unreadable answer ('.$response->status().').');
        }

        $data = (array) $response->json('data');
        $status = strtolower((string) ($data['status'] ?? ''));
        $outcome = match ($status) {
            'success' => PaymentOutcome::Success,
            'failed', 'reversed' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,   // abandoned, ongoing, pending, processing, queued
        };

        $amount = isset($data['amount']) && is_numeric($data['amount'])
            ? (string) BigDecimal::of((string) $data['amount'])->dividedBy(100, 2)
            : null;

        return new VerifiedPayment(
            $outcome,
            (string) ($data['reference'] ?? $reference),
            $amount,
            isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            isset($data['id']) ? (string) $data['id'] : null,
            $status,
        );
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $signature = strtolower($this->header($headers, 'x-paystack-signature'));
        $expected = hash_hmac('sha512', $rawBody, $this->secretKey());

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            throw DepositGatewayException::signature();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = (string) ($payload['event'] ?? '');
        $data = (array) ($payload['data'] ?? []);
        $reference = $type === 'charge.success' && is_string($data['reference'] ?? null) ? $data['reference'] : null;
        $id = isset($data['id']) ? (string) $data['id'] : null;

        return new WebhookEvent(
            mb_substr($type.':'.($id ?? $reference ?? hash('sha256', $rawBody)), 0, 150),
            $type,
            $reference,
            $id,
        );
    }
}