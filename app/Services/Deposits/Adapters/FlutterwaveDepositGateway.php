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

/** Flutterwave v3 Standard (hosted checkout). v4 is a different API and is not used here. */
final class FlutterwaveDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'flutterwave';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        $test = str_contains(strtoupper($key), 'TEST');

        if ($this->gateway->mode === PaymentGatewayMode::Production && $test) {
            throw DepositGatewayException::config('A production gateway needs a live Flutterwave key.');
        }

        if ($this->gateway->mode === PaymentGatewayMode::Sandbox && ! $test) {
            throw DepositGatewayException::config('A sandbox gateway must use a test Flutterwave key.');
        }
    }

    public function assertReady(): void
    {
        $this->secretKey();
        $this->webhookSecret();
    }

    public function initialize(InitRequest $request): InitResult
    {
        $key = $this->secretKey();
        $amount = BigDecimal::of($request->amount);

        try {
            $response = $this->http($key)->post('/payments', [
                'tx_ref' => $request->reference,
                'amount' => $amount->getFractionalPart()->isZero() ? (int) (string) $amount->toScale(0) : $request->amount,
                'currency' => $request->currency,
                'redirect_url' => $request->callbackUrl,
                'customer' => ['email' => $request->email, 'name' => $request->name],
                'customizations' => ['title' => (string) config('app.name'), 'description' => $request->description],
                'meta' => ['deposit' => $request->depositUuid],
            ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Flutterwave did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Flutterwave had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Flutterwave rejected the request ('.$response->status().').');
        }

        if ($response->json('status') !== 'success') {
            throw DepositGatewayException::ambiguous('Flutterwave returned an unreadable answer.');
        }

        return new InitResult($this->checkoutUrl($response->json('data.link')));
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        $key = $this->secretKey();

        try {
            $response = $providerTxId !== null
                ? $this->http($key)->get('/transactions/'.rawurlencode($providerTxId).'/verify')
                : $this->http($key)->get('/transactions/verify_by_reference', ['tx_ref' => $reference]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Flutterwave did not answer in time.');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Flutterwave refused our credentials.');
        }

        if (in_array($response->status(), [400, 404], true)) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, null, 'not_found');
        }

        if (! $response->successful() || $response->json('status') !== 'success' || ! is_array($response->json('data'))) {
            throw DepositGatewayException::ambiguous('Flutterwave returned an unreadable answer ('.$response->status().').');
        }

        $data = (array) $response->json('data');
        $status = strtolower((string) ($data['status'] ?? ''));
        $outcome = match ($status) {
            'successful', 'succeeded' => PaymentOutcome::Success,
            'failed', 'cancelled' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };

        return new VerifiedPayment(
            $outcome,
            (string) ($data['tx_ref'] ?? $reference),
            isset($data['amount']) && is_numeric($data['amount']) ? (string) $data['amount'] : null,
            isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            isset($data['id']) ? (string) $data['id'] : null,
            $status,
        );
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $signature = $this->header($headers, 'verif-hash');

        if ($signature === '' || ! hash_equals($this->webhookSecret(), $signature)) {
            throw DepositGatewayException::signature();
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $type = (string) ($payload['event'] ?? '');
        $data = (array) ($payload['data'] ?? []);
        $reference = $type === 'charge.completed' && is_string($data['tx_ref'] ?? null) ? $data['tx_ref'] : null;
        $id = isset($data['id']) ? (string) $data['id'] : null;
        $status = (string) ($data['status'] ?? '');

        return new WebhookEvent(
            mb_substr($type.':'.($id ?? $reference ?? hash('sha256', $rawBody)).':'.$status, 0, 150),
            $type,
            $reference,
            $id,
        );
    }
}