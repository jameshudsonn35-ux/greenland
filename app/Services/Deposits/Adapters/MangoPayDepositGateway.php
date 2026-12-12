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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class MangoPayDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'mangopay';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        // MANGOPAY uses the account mode to select its sandbox or production API host.
    }

    public function assertReady(): void
    {
        $this->credential('client_id');
        $this->secretKey();

        $baseUrl = $this->apiRoot();
        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        $sandbox = $this->gateway->mode === PaymentGatewayMode::Sandbox;

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || ($sandbox && $host !== 'api.sandbox.mangopay.com')
            || (! $sandbox && $host !== 'api.mangopay.com')) {
            throw DepositGatewayException::config('The MANGOPAY API base URL does not match the gateway mode.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        if ($request->userId === null) {
            throw DepositGatewayException::config('The MANGOPAY user context is missing.');
        }

        [$userId, $walletId] = $this->providerWallet($request);
        $clientId = $this->credential('client_id');
        $token = $this->accessToken();

        try {
            $response = $this->api($token)->post('/'.$clientId.'/payins/card/web', [
                'AuthorId' => $userId,
                'DebitedFunds' => ['Currency' => $request->currency, 'Amount' => (int) $request->minor],
                'Fees' => ['Currency' => $request->currency, 'Amount' => 0],
                'CreditedWalletId' => $walletId,
                'ReturnURL' => $request->callbackUrl,
                'CardType' => 'CB_VISA_MASTERCARD',
                'Culture' => 'EN',
                'SecureMode' => 'DEFAULT',
                'Tag' => $request->reference,
            ]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('MANGOPAY did not answer in time.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('MANGOPAY had a server error ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw DepositGatewayException::rejected('MANGOPAY rejected the request ('.$response->status().').');
        }

        $id = $response->json('Id');
        $url = $response->json('RedirectURL');

        if (! is_string($id) || ! is_string($url)) {
            throw DepositGatewayException::ambiguous('MANGOPAY returned an unreadable hosted card payment.');
        }

        return new InitResult($this->checkoutUrl($url), $id);
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (! is_string($providerTxId) || $providerTxId === '') {
            throw DepositGatewayException::ambiguous('MANGOPAY pay-in ID is missing.');
        }

        try {
            $response = $this->api($this->accessToken())
                ->get('/'.$this->credential('client_id').'/payins/'.rawurlencode($providerTxId));
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('MANGOPAY did not answer in time.');
        }

        if ($response->status() === 404) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('MANGOPAY refused our credentials.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw DepositGatewayException::ambiguous('MANGOPAY returned an unreadable answer ('.$response->status().').');
        }

        $data = (array) $response->json();
        $status = strtoupper((string) ($data['Status'] ?? ''));
        $outcome = match ($status) {
            'SUCCEEDED' => PaymentOutcome::Success,
            'FAILED' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };
        $currency = is_string(data_get($data, 'DebitedFunds.Currency')) ? strtoupper(data_get($data, 'DebitedFunds.Currency')) : null;
        $minor = data_get($data, 'DebitedFunds.Amount');
        $decimals = $currency === null ? null : Currency::query()->where('code', $currency)->value('decimal_places');
        $amount = is_numeric($minor) && is_numeric($decimals)
            ? (string) BigDecimal::of((string) $minor)->dividedBy(BigDecimal::of(10)->power((int) $decimals), 8)
            : null;
        $tag = is_string($data['Tag'] ?? null) ? $data['Tag'] : $reference;

        return new VerifiedPayment($outcome, $tag, $amount, $currency, $providerTxId, $status);
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $resourceId = is_string($payload['RessourceId'] ?? null) ? $payload['RessourceId'] : null;
        $type = (string) ($payload['EventType'] ?? '');
        $isPayIn = str_starts_with($type, 'PAYIN_');
        $eventId = implode(':', array_filter([
            $resourceId,
            $type,
            (string) ($payload['Date'] ?? hash('sha256', $rawBody)),
        ]));

        return new WebhookEvent(
            mb_substr($eventId, 0, 150),
            $type,
            null,
            $isPayIn ? $resourceId : null,
        );
    }

    /** @return array{string, string} */
    private function providerWallet(InitRequest $request): array
    {
        $currency = strtoupper($request->currency);
        $lock = Cache::lock('deposit:mangopay:wallet:'.$this->account->getKey().':'.$request->userId.':'.$currency, 30);

        if (! $lock->get()) {
            throw DepositGatewayException::ambiguous('MANGOPAY wallet setup is already in progress.');
        }

        try {
            $mapping = DB::table('provider_wallet_mappings')
                ->where('provider_account_id', $this->account->getKey())
                ->where('user_id', $request->userId)
                ->where('currency_code', $currency)
                ->first();

            if ($mapping !== null) {
                return [$mapping->external_user_id, $mapping->external_wallet_id];
            }

            $names = preg_split('/\s+/', trim($request->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];

            if (count($names) < 2) {
                throw DepositGatewayException::rejected('Add both your first and last name to use MANGOPAY.');
            }

            $token = $this->accessToken();
            $clientId = $this->credential('client_id');

            try {
                $userResponse = $this->api($token)->post('/'.$clientId.'/sca/users/natural', [
                    'UserCategory' => 'PAYER',
                    'FirstName' => $names[0],
                    'LastName' => $names[1],
                    'Email' => $request->email,
                    'TermsAndConditionsAccepted' => false,
                    'Tag' => 'greenland-user-'.$request->userId,
                ]);
            } catch (ConnectionException) {
                throw DepositGatewayException::ambiguous('MANGOPAY did not answer while creating the payer profile.');
            }

            if (! $userResponse->successful() || ! is_string($userResponse->json('Id'))) {
                throw DepositGatewayException::ambiguous('MANGOPAY could not create the payer profile ('.$userResponse->status().').');
            }

            $externalUserId = $userResponse->json('Id');

            try {
                $walletResponse = $this->api($token)->post('/'.$clientId.'/wallets', [
                    'Owners' => [$externalUserId],
                    'Currency' => $currency,
                    'Description' => 'Greenland deposit wallet',
                    'Tag' => 'greenland-user-'.$request->userId.'-'.$currency,
                ]);
            } catch (ConnectionException) {
                throw DepositGatewayException::ambiguous('MANGOPAY did not answer while creating the payer wallet.');
            }

            if (! $walletResponse->successful() || ! is_string($walletResponse->json('Id'))) {
                throw DepositGatewayException::ambiguous('MANGOPAY could not create the payer wallet ('.$walletResponse->status().').');
            }

            $externalWalletId = $walletResponse->json('Id');
            DB::table('provider_wallet_mappings')->insert([
                'provider_account_id' => $this->account->getKey(),
                'user_id' => $request->userId,
                'currency_code' => $currency,
                'external_user_id' => $externalUserId,
                'external_wallet_id' => $externalWalletId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [$externalUserId, $externalWalletId];
        } finally {
            $lock->release();
        }
    }

    private function accessToken(): string
    {
        try {
            $response = Http::baseUrl($this->apiRoot())
                ->withBasicAuth($this->credential('client_id'), $this->secretKey())
                ->acceptJson()
                ->asForm()
                ->timeout((int) config('deposits.http.timeout', 15))
                ->connectTimeout((int) config('deposits.http.connect_timeout', 5))
                ->post('/oauth/token', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('MANGOPAY did not answer in time while authenticating.');
        }

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw DepositGatewayException::config('MANGOPAY could not authorize this account.');
        }

        return $response->json('access_token');
    }

    private function api(string $token): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl($this->apiRoot())
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }

    private function apiRoot(): string
    {
        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';

        return rtrim((string) config('deposits.base_urls.mangopay.'.$mode), '/');
    }
}
