<?php

namespace App\Services\Deposits\Adapters;

use App\Enums\PaymentGatewayMode;
use App\Models\Currency;
use App\Models\Deposit;
use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;
use Brick\Math\BigDecimal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class BraintreeDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'braintree';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
        // Braintree credentials are selected by the configured sandbox or production endpoint.
    }

    public function assertReady(): void
    {
        $this->credential('public_key');
        $this->secretKey();
        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';
        $baseUrl = (string) config('deposits.base_urls.braintree.'.$mode);
        $expectedHost = $mode === 'production' ? 'payments.braintree-api.com' : 'payments.sandbox.braintree-api.com';

        if (parse_url($baseUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($baseUrl, PHP_URL_HOST) !== $expectedHost
            || parse_url($baseUrl, PHP_URL_PATH) !== '/graphql') {
            throw DepositGatewayException::config('The Braintree GraphQL endpoint does not match the gateway mode.');
        }

        foreach ((array) $this->gateway->supported_currencies as $currency) {
            if (is_string($currency) && trim($currency) !== '') {
                $this->merchantAccount($currency);
            }
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        $this->merchantAccount($request->currency);

        return new InitResult('');
    }

    public function clientToken(string $currency): string
    {
        $merchantAccount = $this->merchantAccount($currency);
        $query = <<<'GRAPHQL'
            mutation CreateClientToken($input: CreateClientTokenInput) {
              createClientToken(input: $input) {
                clientToken
              }
            }
            GRAPHQL;

        $result = $this->graphql($query, [
            'input' => ['clientToken' => ['merchantAccountId' => $merchantAccount, 'version' => 3]],
        ], 'client token');
        $token = data_get($result, 'createClientToken.clientToken');

        if (! is_string($token) || $token === '') {
            throw DepositGatewayException::ambiguous('Braintree returned an unreadable client token.');
        }

        return $token;
    }

    public function charge(string $nonce, Deposit $deposit): string
    {
        $currency = strtoupper((string) $deposit->currency_code);
        $amount = BigDecimal::of((string) ($deposit->metadata['total_charge']
            ?? BigDecimal::of((string) $deposit->requested_amount)->plus((string) $deposit->fee_amount)));
        $query = <<<'GRAPHQL'
            mutation ChargePaymentMethod($input: ChargePaymentMethodInput!) {
              chargePaymentMethod(input: $input) {
                transaction {
                  id
                  status
                }
              }
            }
            GRAPHQL;

        $result = $this->graphql($query, [
            'input' => [
                'apiRequestKey' => (string) $deposit->uuid,
                'paymentMethodId' => $nonce,
                'transaction' => [
                    'amount' => (string) $amount,
                    'orderId' => (string) $deposit->provider_reference,
                    'merchantAccountId' => $this->merchantAccount($currency),
                ],
            ],
        ], 'charge');
        $transactionId = data_get($result, 'chargePaymentMethod.transaction.id');

        if (! is_string($transactionId) || $transactionId === '') {
            throw DepositGatewayException::rejected('Braintree could not process this card payment.');
        }

        return $transactionId;
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        if (is_string($providerTxId) && $providerTxId !== '') {
            $query = <<<'GRAPHQL'
                query GetTransaction($id: ID!) {
                  node(id: $id) {
                    ... on Transaction {
                      id
                      orderId
                      status
                      amount {
                        value
                        currencyCode
                      }
                    }
                  }
                }
                GRAPHQL;

            $result = $this->graphql($query, ['id' => $providerTxId], 'payment verification');
            $transaction = (array) ($result['node'] ?? []);
        } else {
            $query = <<<'GRAPHQL'
                query FindTransaction($input: TransactionSearchInput!, $first: Int) {
                  transactions(input: $input, first: $first) {
                    edges {
                      node {
                        id
                        orderId
                        status
                        amount {
                          value
                          currencyCode
                        }
                      }
                    }
                  }
                }
                GRAPHQL;

            $result = $this->graphql($query, [
                'input' => ['orderId' => ['is' => $reference]],
                'first' => 2,
            ], 'payment search');
            $matches = data_get($result, 'transactions.edges', []);

            if (count($matches) === 0) {
                return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, null, 'not_found');
            }

            if (count($matches) !== 1) {
                throw DepositGatewayException::ambiguous('Braintree found multiple payments for the deposit reference.');
            }

            $transaction = (array) data_get($matches, '0.node', []);
        }

        if ($transaction === []) {
            return new VerifiedPayment(PaymentOutcome::NotFound, $reference, null, null, $providerTxId, 'not_found');
        }

        $status = strtoupper((string) ($transaction['status'] ?? ''));
        $outcome = match ($status) {
            'SUBMITTED_FOR_SETTLEMENT', 'SETTLING', 'SETTLED', 'SETTLEMENT_PENDING' => PaymentOutcome::Success,
            'PROCESSOR_DECLINED', 'GATEWAY_REJECTED', 'FAILED', 'VOIDED' => PaymentOutcome::Failed,
            default => PaymentOutcome::Pending,
        };
        $amount = data_get($transaction, 'amount.value');
        $currency = is_string(data_get($transaction, 'amount.currencyCode'))
            ? strtoupper((string) data_get($transaction, 'amount.currencyCode'))
            : null;
        $decimals = $currency === null ? null : Currency::query()->where('code', $currency)->value('decimal_places');
        $referenceAmount = is_numeric($amount) && is_numeric($decimals)
            ? (string) BigDecimal::of((string) $amount)->toScale((int) $decimals)
            : (is_numeric($amount) ? (string) $amount : null);
        $transactionReference = is_string($transaction['orderId'] ?? null) ? $transaction['orderId'] : $reference;

        return new VerifiedPayment(
            $outcome,
            $transactionReference,
            $referenceAmount,
            $currency,
            is_string($transaction['id'] ?? null) ? $transaction['id'] : $providerTxId,
            $status,
        );
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        throw DepositGatewayException::signature('Braintree deposit webhooks are not enabled for this integration.');
    }

    private function merchantAccount(string $currency): string
    {
        $merchantAccount = data_get($this->gateway->config, 'merchant_accounts.'.strtoupper($currency));

        if (! is_string($merchantAccount) || trim($merchantAccount) === '') {
            throw DepositGatewayException::config('This Braintree gateway has no merchant account configured for the selected currency.');
        }

        return trim($merchantAccount);
    }

    /** @param array<string, mixed> $variables
     *  @return array<string, mixed> */
    private function graphql(string $query, array $variables, string $operation): array
    {
        try {
            $response = $this->request()->post('', ['query' => $query, 'variables' => $variables]);
        } catch (ConnectionException) {
            throw DepositGatewayException::ambiguous('Braintree did not answer in time during '.$operation.'.');
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw DepositGatewayException::config('Braintree refused our credentials.');
        }

        if ($response->serverError()) {
            throw DepositGatewayException::ambiguous('Braintree had a server error during '.$operation.' ('.$response->status().').');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw DepositGatewayException::rejected('Braintree rejected the '.$operation.' request.');
        }

        $body = (array) $response->json();

        if (isset($body['errors'])) {
            throw DepositGatewayException::rejected('Braintree could not complete the '.$operation.' request.');
        }

        $data = $body['data'] ?? null;

        if (! is_array($data)) {
            throw DepositGatewayException::ambiguous('Braintree returned an unreadable '.$operation.' response.');
        }

        return $data;
    }

    private function request(): PendingRequest
    {
        $mode = $this->gateway->mode === PaymentGatewayMode::Production ? 'production' : 'sandbox';
        $baseUrl = rtrim((string) config('deposits.base_urls.braintree.'.$mode), '/');

        return Http::baseUrl($baseUrl)
            ->withBasicAuth($this->credential('public_key'), $this->secretKey())
            ->withHeaders(['Braintree-Version' => '2019-01-01'])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('deposits.http.timeout', 15))
            ->connectTimeout((int) config('deposits.http.connect_timeout', 5));
    }
}
