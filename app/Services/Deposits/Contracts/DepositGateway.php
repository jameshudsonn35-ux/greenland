<?php

namespace App\Services\Deposits\Contracts;

use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;

interface DepositGateway
{
    /** @throws DepositGatewayException when credentials are missing or do not match the gateway mode */
    public function assertReady(): void;

    /** @throws DepositGatewayException rejected = definitely not created, ambiguous = unknown */
    public function initialize(InitRequest $request): InitResult;

    /** Asks the gateway itself what happened. This is the only source of truth for crediting. */
    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment;

    /** @param array<string, string|array<int, string>> $headers lower-case header names
     * @throws DepositGatewayException signature kind when the request is not authentic */
    public function parseWebhook(string $rawBody, array $headers): WebhookEvent;
}