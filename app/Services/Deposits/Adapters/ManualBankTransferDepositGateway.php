<?php

namespace App\Services\Deposits\Adapters;

use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\Data\InitResult;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\WebhookEvent;
use App\Services\Deposits\DepositGatewayException;

final class ManualBankTransferDepositGateway extends AbstractDepositGateway
{
    protected function driver(): string
    {
        return 'manual';
    }

    protected function assertKeyMatchesMode(string $key): void
    {
    }

    public function assertReady(): void
    {
        if (! $this->gateway->requires_proof || ! $this->gateway->deposit_needs_approval
            || trim((string) $this->gateway->instructions) === '') {
            throw DepositGatewayException::config('Bank transfer instructions and manual approval are not configured.');
        }
    }

    public function initialize(InitRequest $request): InitResult
    {
        $this->assertReady();

        return new InitResult('');
    }

    public function verify(string $reference, ?string $providerTxId = null): VerifiedPayment
    {
        return new VerifiedPayment(PaymentOutcome::Pending, $reference, null, null, $providerTxId, 'manual_proof_required');
    }

    public function parseWebhook(string $rawBody, array $headers): WebhookEvent
    {
        throw DepositGatewayException::signature('Manual bank transfers do not accept provider webhooks.');
    }
}
