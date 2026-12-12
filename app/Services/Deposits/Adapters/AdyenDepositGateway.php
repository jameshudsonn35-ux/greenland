<?php

namespace App\Services\Deposits\Adapters;

use Adyen\Util\HmacSignature;
use Adyen\AdyenException;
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

final class AdyenDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'adyen';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        // Adyen API keys do not expose their environment in a stable prefix; the account's endpoint controls it.
    }

    public function assertReady(): void
    {
        $this->secretKey();
        $this->credential('merchant_account');
        $this->webhookSecret();

        $baseUrl = $this->apiBaseUrl();
        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || (! str_ends_with($host, '.adyen.com') && ! str_ends_with($host, '.adyenpayments.com'))
            || ! str_ends_with(rtrim($baseUrl, '/'), '/v71')
            || ($this->gateway->mode === PaymentGatewayMode::Sandbox && ! str_contains($host, 'checkout-test'))
            || ($this->gateway->mode === PaymentGatewayMode::Production && str_contains($host, 'checkout-test'))) {
            throw DepositGatewayException::config('The Adyen API base URL is missing or invalid for this account.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        try {
            $response = $this->request()->post('/paymentLinks', [
                'amount' => ['currency' => $request->currency, 'value' => (int) $request->minor],
                'reference' => $request->reference,
                'merchantAccount' => $this->credential('merchant_account'),
                'returnUrl' => $request->callbackUrl,
                'shopperEmail' => $request->email,
                'description' => $request->description,
            ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Adyen did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Adyen had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('Adyen rejected the request ('.$response->status().').');
        }

        $id = $response->json('id');
        $url = $response->json('url');

        if (! is_string($id) || ! is_string($url)) {
            throw DepositGatewayException::ambiguous('Adyen returned an unreadable payment link.');
        }

        return new InitResult($this->checkoutUrl($url), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        return new VerifiedPayment(PaymentOutcome::Pending, $reference, null, null, $providerTxId, 'awaiting_authorisation_webhook');
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $payload = json_decode($rawBody, true);

        if (! is_array($payload) || ! is_array($payload['notificationItems'] ?? null)) {
            throw DepositGatewayException::signature();
        }

        $validator = new HmacSignature;
        $events = [];
        $webhookSecret = $this->webhookSecret();

        $isLive = filter_var($payload['live'] ?? null, FILTER_VALIDATE_BOOLEAN);

        if ($isLive !== ($this->gateway->mode === PaymentGatewayMode::Production)) {
            throw DepositGatewayException::signature();
        }

        foreach ($payload['notificationItems'] as $wrapper) {
            $item = (array) data_get($wrapper, 'NotificationRequestItem', []);

            if ($item === []) {
                continue;
            }

            try {
                $valid = $validator->isValidNotificationHMAC($webhookSecret, $item);
            } catch (AdyenException) {
                $valid = false;
            }

            if (! $valid) {
                throw DepositGatewayException::signature();
            }

            $type = (string) ($item['eventCode'] ?? '');
            $reference = is_string($item['merchantReference'] ?? null) ? $item['merchantReference'] : null;
            $providerTxId = is_string($item['pspReference'] ?? null) ? $item['pspReference'] : null;
            $success = strtolower((string) ($item['success'] ?? ''));
            $outcome = $type === 'AUTHORISATION'
                ? ($success === 'true' ? PaymentOutcome::Success : ($success === 'false' ? PaymentOutcome::Failed : PaymentOutcome::Pending))
                : PaymentOutcome::Pending;
            $currency = is_string(data_get($item, 'amount.currency')) ? strtoupper(data_get($item, 'amount.currency')) : null;
            $minor = data_get($item, 'amount.value');
            $decimals = $currency === null ? null : Currency::query()->where('code', $currency)->value('decimal_places');
            $amount = is_numeric($minor) && is_numeric($decimals)
                ? (string) BigDecimal::of((string) $minor)->dividedBy(BigDecimal::of(10)->power((int) $decimals), 8)
                : null;

            $events[] = new WebhookEvent(
                mb_substr(implode(':', array_filter([$providerTxId, $type, $success])), 0, 150),
                $type,
                $reference,
                $providerTxId,
                new VerifiedPayment($outcome, $reference ?? '', $amount, $currency, $providerTxId, $success),
            );
        }

        if ($events === []) {
            return new WebhookEvent((string) ($payload['live'] ?? 'unknown').':'.hash('sha256', $rawBody), 'unrecognized', null, null);
        }

        $first = array_shift($events);

        return new WebhookEvent(
            $first->eventId,
            $first->type,
            $first->reference,
            $first->providerTxId,
            $first->verifiedPayment,
            $events,
        );
    }

    private function request(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl(rtrim($this->apiBaseUrl(), '/'))
            ->withHeaders(['X-API-Key' => $this->secretKey()])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }

    private function apiBaseUrl(): string
    {
        $mode = $this->gateway->mode->value;

        return rtrim((string) config('deposits.base_urls.adyen.'.$mode), '/');
    }
}
