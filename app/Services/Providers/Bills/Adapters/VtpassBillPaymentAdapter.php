<?php

namespace App\Services\Providers\Bills\Adapters;

use App\Enums\BillAmountType;
use App\Enums\BillOrderStatus;
use App\Enums\BillPaymentType;
use App\Models\BillOrder;
use App\Models\BillProduct;
use App\Models\Country;
use App\Models\ProviderAccount;
use App\Services\Providers\Bills\BillPaymentProviderException;
use App\Services\Providers\Bills\Contracts\BillPaymentProvider;
use App\Services\Providers\Bills\Data\BillCatalogItem;
use App\Services\Providers\Bills\Data\BillCustomerValidationResult;
use App\Services\Providers\Bills\Data\BillProviderTransactionResult;
use App\Services\Providers\ProviderCredentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class VtpassBillPaymentAdapter implements BillPaymentProvider
{
    public function __construct(private readonly ProviderCredentials $credentials) {}

    /** @return list<string> */
    public function requiredCredentials(): array
    {
        return ['api_key', 'public_key', 'secret_key'];
    }

    /** @return list<BillPaymentType> */
    public function supportedServices(): array
    {
        return [
            BillPaymentType::Airtime,
            BillPaymentType::Data,
            BillPaymentType::Electricity,
            BillPaymentType::CableTv,
        ];
    }

    /** @return iterable<BillCatalogItem> */
    public function fetchCatalog(
        ProviderAccount $account,
        Country $country,
        BillPaymentType $service,
    ): iterable {
        if (strtoupper($country->iso2) !== 'NG' || ! in_array($service, $this->supportedServices(), true)) {
            throw $this->failure('unsupported_market_or_service');
        }

        $identifier = match ($service) {
            BillPaymentType::Airtime => 'airtime',
            BillPaymentType::Data => 'data',
            BillPaymentType::Electricity => 'electricity-bill',
            BillPaymentType::CableTv => 'tv-subscription',
            default => throw $this->failure('unsupported_service'),
        };
        $services = $this->serviceRows($this->requestJson($account, 'GET', '/api/services', ['identifier' => $identifier]));
        $items = [];

        foreach ($services as $providerService) {
            $serviceId = $this->requiredIdentifier($providerService['serviceID'] ?? null, 'service_id_invalid');
            $serviceName = $this->requiredText($providerService['name'] ?? null, 'service_name_invalid');
            $fees = $this->feeFields($providerService['convinience_fee'] ?? null);

            if ($service === BillPaymentType::Airtime) {
                $items[] = new BillCatalogItem(
                    service: $service,
                    billerCode: $serviceId,
                    billerName: $serviceName,
                    providerProductCode: $serviceId,
                    name: __('Airtime'),
                    amountType: BillAmountType::Variable,
                    currencyCode: 'NGN',
                    providerCostCurrencyCode: 'NGN',
                    minimumAmount: $this->optionalMoney($providerService['minimum_amount'] ?? $providerService['minimium_amount'] ?? null),
                    maximumAmount: $this->optionalMoney($providerService['maximum_amount'] ?? null),
                    providerCostRate: '1',
                    serviceFeeFixed: $fees['fixed'],
                    serviceFeePercent: $fees['percent'],
                    customerFields: [
                        ['name' => 'phone', 'label' => __('Recipient phone number'), 'type' => 'phone', 'required' => true],
                    ],
                    meta: ['service_id' => $serviceId],
                );

                continue;
            }

            if ($service === BillPaymentType::Electricity) {
                foreach (['prepaid', 'postpaid'] as $meterType) {
                    $items[] = new BillCatalogItem(
                        service: $service,
                        billerCode: $serviceId,
                        billerName: $serviceName,
                        providerProductCode: $serviceId.':'.$meterType,
                        name: $serviceName.' - '.ucfirst($meterType),
                        amountType: BillAmountType::Variable,
                        currencyCode: 'NGN',
                        providerCostCurrencyCode: 'NGN',
                        minimumAmount: $this->optionalMoney($providerService['minimum_amount'] ?? $providerService['minimium_amount'] ?? null),
                        maximumAmount: $this->optionalMoney($providerService['maximum_amount'] ?? null),
                        providerCostRate: '1',
                        serviceFeeFixed: $fees['fixed'],
                        serviceFeePercent: $fees['percent'],
                        customerFields: [
                            ['name' => 'meter_number', 'label' => __('Meter number'), 'type' => 'account', 'required' => true],
                            ['name' => 'phone', 'label' => __('Phone number'), 'type' => 'phone', 'required' => true],
                        ],
                        requiresValidation: true,
                        meta: ['service_id' => $serviceId, 'variation_code' => $meterType],
                    );
                }

                continue;
            }

            $variationResponse = $this->requestJson(
                $account,
                'GET',
                '/api/service-variations',
                ['serviceID' => $serviceId],
            );
            $variationFees = $this->feeFields(
                is_array($variationResponse['content'] ?? null)
                    ? $variationResponse['content']['convinience_fee'] ?? null
                    : null,
            );
            $variations = $this->variationRows($variationResponse);

            foreach ($variations as $variation) {
                if (strtolower($this->requiredText($variation['fixedPrice'] ?? null, 'variation_price_type_invalid')) !== 'yes') {
                    throw $this->failure('unsupported_variable_provider_product');
                }

                $variationCode = $this->requiredIdentifier($variation['variation_code'] ?? null, 'variation_code_invalid');
                $name = $this->requiredText($variation['name'] ?? null, 'variation_name_invalid');
                $amount = $this->requiredMoney($variation['variation_amount'] ?? null, 'variation_amount_invalid');
                $customerFields = $service === BillPaymentType::Data
                    ? [['name' => 'phone', 'label' => __('Recipient phone number'), 'type' => 'phone', 'required' => true]]
                    : [
                        ['name' => 'smartcard_number', 'label' => __('Smartcard number'), 'type' => 'account', 'required' => true],
                        ['name' => 'phone', 'label' => __('Phone number'), 'type' => 'phone', 'required' => true],
                    ];

                $items[] = new BillCatalogItem(
                    service: $service,
                    billerCode: $serviceId,
                    billerName: $serviceName,
                    providerProductCode: $serviceId.':'.$variationCode,
                    name: $name,
                    amountType: BillAmountType::Fixed,
                    currencyCode: 'NGN',
                    providerCostCurrencyCode: 'NGN',
                    fixedAmount: $amount,
                    providerCostFixed: $amount,
                    serviceFeeFixed: $variationFees['fixed'],
                    serviceFeePercent: $variationFees['percent'],
                    customerFields: $customerFields,
                    requiresValidation: $service === BillPaymentType::CableTv,
                    meta: ['service_id' => $serviceId, 'variation_code' => $variationCode],
                );
            }
        }

        if ($items === []) {
            throw $this->failure('empty_provider_catalog');
        }

        return $items;
    }

    /** @param array<string, string> $customerData */
    public function validateCustomer(
        ProviderAccount $account,
        BillProduct $product,
        array $customerData,
    ): BillCustomerValidationResult {
        if (! in_array($product->service, [BillPaymentType::Electricity, BillPaymentType::CableTv], true)) {
            return new BillCustomerValidationResult(valid: true);
        }

        $meta = $product->getAttribute('meta');

        if (! is_array($meta)) {
            throw $this->failure('product_metadata_invalid');
        }

        $serviceId = $this->requiredIdentifier($meta['service_id'] ?? null, 'service_id_invalid');
        $billersCode = $product->service === BillPaymentType::Electricity
            ? $customerData['meter_number'] ?? null
            : $customerData['smartcard_number'] ?? null;
        $billersCode = $this->requiredDigits($billersCode, 'customer_number_invalid');
        $payload = ['serviceID' => $serviceId, 'billersCode' => $billersCode];

        if ($product->service === BillPaymentType::Electricity) {
            $payload['type'] = $this->requiredIdentifier($meta['variation_code'] ?? null, 'meter_type_invalid');
        }

        $response = $this->requestJson($account, 'POST', '/api/merchant-verify', $payload);
        $code = $this->responseCode($response);

        if ($code === '020' && is_array($response['content'] ?? null)) {
            return new BillCustomerValidationResult(valid: true);
        }

        if (in_array($code, ['011', '012'], true)) {
            return new BillCustomerValidationResult(valid: false, safeErrorCode: 'customer_not_found');
        }

        throw $this->failure($code === '030' ? 'biller_unavailable' : 'customer_verification_uncertain');
    }

    public function purchase(
        ProviderAccount $account,
        BillOrder $order,
        string $idempotencyKey,
    ): BillProviderTransactionResult {
        $requestId = $this->storedRequestId($order, $idempotencyKey);

        if (substr($requestId, 0, 8) !== now('Africa/Lagos')->format('Ymd')) {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Failed,
                providerReference: $requestId,
                providerStatus: 'expired_request_id',
                safeErrorCode: 'request_id_expired',
                safeFailureReason: 'The provider request expired before it could be submitted.',
            );
        }

        $meta = $order->meta ?? [];
        $serviceId = $this->requiredIdentifier($meta['provider_service_id'] ?? null, 'service_id_invalid');
        $customerData = $this->customerData($order);
        $phone = $this->requiredDigits($customerData['phone'] ?? null, 'phone_invalid');
        $payload = [
            'request_id' => $requestId,
            'serviceID' => $serviceId,
            'amount' => (string) $order->amount,
            'phone' => $phone,
        ];

        if ($order->service === BillPaymentType::Data) {
            $payload['billersCode'] = $phone;
        } elseif ($order->service === BillPaymentType::Electricity) {
            $payload['billersCode'] = $this->requiredDigits($customerData['meter_number'] ?? null, 'meter_number_invalid');
        } elseif ($order->service === BillPaymentType::CableTv) {
            $payload['billersCode'] = $this->requiredDigits($customerData['smartcard_number'] ?? null, 'smartcard_number_invalid');
            $payload['subscription_type'] = 'change';
        }

        if (in_array($order->service, [BillPaymentType::Data, BillPaymentType::Electricity, BillPaymentType::CableTv], true)) {
            $payload['variation_code'] = $this->requiredIdentifier(
                $meta['provider_variation_code'] ?? null,
                'variation_code_invalid',
            );
        }

        try {
            $response = $this->requestJson($account, 'POST', '/api/pay', $payload, outcomeUnknown: true);
        } catch (BillPaymentProviderException $exception) {
            if ($exception->outcomeUnknown) {
                throw $exception;
            }

            return new BillProviderTransactionResult(
                status: BillOrderStatus::Failed,
                providerReference: $requestId,
                providerStatus: $exception->safeErrorCode,
                safeErrorCode: $exception->safeErrorCode,
                safeFailureReason: 'The provider rejected the bill payment.',
            );
        }

        return $this->transactionResult($response, $requestId);
    }

    public function queryTransaction(
        ProviderAccount $account,
        BillOrder $order,
    ): BillProviderTransactionResult {
        $meta = $order->meta ?? [];
        $requestId = $meta['provider_request_id'] ?? null;

        if (! is_string($requestId) || $requestId === '') {
            throw $this->failure('provider_request_id_missing', outcomeUnknown: true);
        }

        $response = $this->requestJson(
            $account,
            'POST',
            '/api/requery',
            ['request_id' => $requestId],
            outcomeUnknown: true,
        );

        return $this->transactionResult($response, $requestId);
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    private function requestJson(
        ProviderAccount $account,
        string $method,
        string $path,
        array $data = [],
        bool $outcomeUnknown = false,
    ): array {
        try {
            $client = $this->client($account, $method);
            $response = strtoupper($method) === 'GET'
                ? $client->get($path, $data)
                : $client->post($path, $data);
        } catch (ConnectionException $exception) {
            throw $this->failure('provider_timeout', $outcomeUnknown, $exception);
        } catch (RuntimeException $exception) {
            throw $this->failure('credentials_not_ready', false, $exception);
        }

        if (! $response->successful()) {
            throw $this->failure(
                'provider_http_'.$response->status(),
                $outcomeUnknown && ($response->serverError() || $response->tooManyRequests()),
            );
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw $this->failure('provider_response_invalid', $outcomeUnknown);
        }

        $response = [];

        foreach ($json as $key => $value) {
            if (! is_string($key)) {
                throw $this->failure('provider_response_invalid', $outcomeUnknown);
            }

            $response[$key] = $value;
        }

        return $response;
    }

    private function client(ProviderAccount $account, string $method): PendingRequest
    {
        $baseUrl = match ($account->environment) {
            'sandbox' => 'https://sandbox.vtpass.com',
            'production' => 'https://vtpass.com',
            default => throw new RuntimeException('Unsupported VTpass account environment.'),
        };
        $headers = ['api-key' => $this->credentials->get($account, 'api_key')];
        $headers[strtoupper($method) === 'GET' ? 'public-key' : 'secret-key'] = $this->credentials->get(
            $account,
            strtoupper($method) === 'GET' ? 'public_key' : 'secret_key',
        );

        return Http::baseUrl($baseUrl)
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('bill-payments.http.connect_timeout_seconds', 5))
            ->timeout((int) config('bill-payments.http.timeout_seconds', 15));
    }

    /**
     * @param  array<string, mixed>  $response
     * @return list<array<string, mixed>>
     */
    private function serviceRows(array $response): array
    {
        $this->assertCatalogResponse($response);
        $rows = $response['content'] ?? null;

        if (! is_array($rows) || ! array_is_list($rows) || $rows === []) {
            throw $this->failure('provider_catalog_invalid');
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw $this->failure('provider_catalog_invalid');
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $response
     * @return list<array<string, mixed>>
     */
    private function variationRows(array $response): array
    {
        $this->assertCatalogResponse($response);
        $content = $response['content'] ?? null;
        $rows = is_array($content) ? ($content['variations'] ?? null) : null;

        if (! is_array($rows) || ! array_is_list($rows) || $rows === []) {
            throw $this->failure('provider_variations_invalid');
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw $this->failure('provider_variations_invalid');
            }
        }

        return $rows;
    }

    /** @param array<string, mixed> $response */
    private function assertCatalogResponse(array $response): void
    {
        if ($this->responseCode($response) !== '000') {
            throw $this->failure('provider_catalog_rejected');
        }
    }

    /** @param array<string, mixed> $response */
    private function transactionResult(array $response, string $requestId): BillProviderTransactionResult
    {
        $code = $this->responseCode($response);
        $content = $response['content'] ?? null;
        $transaction = is_array($content) ? ($content['transactions'] ?? null) : null;
        $providerStatus = is_array($transaction) && is_string($transaction['status'] ?? null)
            ? strtolower($transaction['status'])
            : null;
        $reference = $this->optionalText($response['requestId'] ?? $response['request_id'] ?? null) ?? $requestId;

        if ($code === '040') {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Reversed,
                providerReference: $reference,
                providerStatus: $providerStatus ?? 'reversed',
                safeErrorCode: 'provider_reversed',
                safeFailureReason: 'The provider reversed the bill payment.',
            );
        }

        if (in_array($code, ['016', '091'], true)) {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Failed,
                providerReference: $reference,
                providerStatus: $providerStatus ?? $code,
                safeErrorCode: 'provider_declined',
                safeFailureReason: 'The provider did not complete the bill payment.',
            );
        }

        if (in_array($code, ['010', '011', '012', '013', '017', '018', '021', '022', '023', '024', '027', '028', '030', '031', '032', '034', '035', '087'], true)) {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Failed,
                providerReference: $reference,
                providerStatus: $code,
                safeErrorCode: 'provider_rejected',
                safeFailureReason: 'The provider rejected the bill payment.',
            );
        }

        if ($code === '000' && $providerStatus === 'delivered') {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Completed,
                providerReference: $reference,
                providerStatus: $providerStatus,
                fulfillmentData: $this->fulfillmentData($response),
            );
        }

        if ($code === '099' || in_array($providerStatus, ['initiated', 'pending', 'processing'], true)) {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Processing,
                providerReference: $reference,
                providerStatus: $providerStatus ?? $code,
                nextCheckSeconds: 60,
            );
        }

        if ($providerStatus === 'failed') {
            return new BillProviderTransactionResult(
                status: BillOrderStatus::Failed,
                providerReference: $reference,
                providerStatus: $providerStatus,
                safeErrorCode: 'provider_declined',
                safeFailureReason: 'The provider did not complete the bill payment.',
            );
        }

        return new BillProviderTransactionResult(
            status: BillOrderStatus::Unknown,
            providerReference: $reference,
            providerStatus: $providerStatus ?? $code,
            safeErrorCode: 'provider_outcome_unclear',
            nextCheckSeconds: 60,
        );
    }

    /** @param array<string, mixed> $response
     * @return array<string, mixed>|null
     */
    private function fulfillmentData(array $response): ?array
    {
        $fulfillment = [];

        foreach (['token', 'purchased_code', 'units', 'exchangeReference', 'tariff'] as $key) {
            $value = $this->optionalText($response[$key] ?? null);

            if ($value !== null && mb_strlen($value) <= 255) {
                $fulfillment[$key] = $value;
            }
        }

        return $fulfillment === [] ? null : $fulfillment;
    }

    /** @return array{fixed: string|null, percent: string|null} */
    private function feeFields(mixed $value): array
    {
        if ($value === null) {
            return ['fixed' => null, 'percent' => null];
        }

        $fee = $this->optionalText($value);

        if ($fee === null) {
            throw $this->failure('provider_fee_invalid');
        }

        if (preg_match('/^N\\s*(\\d+(?:\\.\\d{1,8})?)$/i', str_replace(',', '', $fee), $matches) === 1) {
            return ['fixed' => $matches[1], 'percent' => null];
        }

        if (preg_match('/^(\\d+(?:\\.\\d{1,2})?)\\s*%$/', $fee, $matches) === 1) {
            return ['fixed' => null, 'percent' => $matches[1]];
        }

        throw $this->failure('provider_fee_invalid');
    }

    private function requiredMoney(mixed $value, string $errorCode): string
    {
        $money = $this->optionalMoney($value);

        if ($money === null) {
            throw $this->failure($errorCode);
        }

        return $money;
    }

    private function optionalMoney(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $money = trim((string) $value);

        return preg_match('/^\\d+(?:\\.\\d{1,8})?$/', $money) === 1 ? $money : null;
    }

    private function requiredIdentifier(mixed $value, string $errorCode): string
    {
        $identifier = $this->optionalText($value);

        if ($identifier === null || preg_match('/^[A-Za-z0-9_-]{1,120}$/', $identifier) !== 1) {
            throw $this->failure($errorCode);
        }

        return $identifier;
    }

    private function requiredText(mixed $value, string $errorCode): string
    {
        $text = $this->optionalText($value);

        if ($text === null || mb_strlen($text) > 200) {
            throw $this->failure($errorCode);
        }

        return $text;
    }

    private function optionalText(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function requiredDigits(mixed $value, string $errorCode): string
    {
        $text = $this->optionalText($value);

        if ($text === null || preg_match('/^\\d{7,20}$/', $text) !== 1) {
            throw $this->failure($errorCode);
        }

        return $text;
    }

    /**
     * @return array<string, string>
     */
    private function customerData(BillOrder $order): array
    {
        $customerData = $order->getAttribute('customer_data');

        if (! is_array($customerData)) {
            throw $this->failure('customer_data_invalid');
        }

        foreach ($customerData as $key => $value) {
            if (! is_string($key) || ! is_string($value)) {
                throw $this->failure('customer_data_invalid');
            }
        }

        return $customerData;
    }

    private function storedRequestId(BillOrder $order, string $idempotencyKey): string
    {
        $requestId = $order->meta['provider_request_id'] ?? null;

        if (! is_string($requestId)
            || ! hash_equals($requestId, $idempotencyKey)
            || preg_match('/^\\d{12}[A-Za-z0-9]{1,60}$/', $requestId) !== 1) {
            throw $this->failure('provider_request_id_invalid');
        }

        return $requestId;
    }

    /** @param array<string, mixed> $response */
    private function responseCode(array $response): ?string
    {
        $code = $response['code'] ?? $response['response_description'] ?? null;

        return is_string($code) || is_int($code) ? (string) $code : null;
    }

    private function failure(
        string $safeErrorCode,
        bool $outcomeUnknown = false,
        ?Throwable $previous = null,
    ): BillPaymentProviderException {
        return new BillPaymentProviderException(
            safeErrorCode: $safeErrorCode,
            message: 'The VTpass bill-payment request could not be completed.',
            outcomeUnknown: $outcomeUnknown,
            previous: $previous,
        );
    }
}
