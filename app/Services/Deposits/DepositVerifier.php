<?php

namespace App\Services\Deposits;

use App\Models\Deposit;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\WebhookEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Asks the gateway what really happened, then lets DepositSettlement decide. */
final class DepositVerifier
{
    public function __construct(
        private readonly DepositGatewayManager $manager,
        private readonly DepositSettlement $settlement,
    ) {}

    /** @throws DepositGatewayException */
    public function verify(Deposit $deposit, string $source, ?string $providerTxId = null): Deposit
    {
        $lock = Cache::lock('deposit:verify:'.$deposit->uuid, 30);

        if (! $lock->get()) {
            return $deposit->refresh();   // someone else is verifying right now
        }

        try {
            $gateway = $deposit->paymentGateway()->with(['provider', 'providerAccount'])->first()
                ?? throw new RuntimeException('Deposit has no gateway.');
            $payment = $this->manager->adapter($gateway)->verify(
                (string) $deposit->provider_reference,
                $providerTxId ?? ($deposit->metadata['provider_tx_id'] ?? null),
            );
            $deposit = $this->settlement->apply($deposit, $payment, $source);

            if (in_array($payment->outcome, [PaymentOutcome::Pending, PaymentOutcome::NotFound], true)) {
                $deposit = $this->settlement->expireIfDue($deposit);
            }

            return $deposit;
        } finally {
            $lock->release();
        }
    }

    /** Used by the status poll: at most one gateway call per deposit every few seconds, never throws. */
    public function verifyIfDue(Deposit $deposit, string $source): Deposit
    {
        $graceHours = max(1, (int) config('deposits.late_payment_hours', 24));
        $open = in_array($deposit->status, ['created', 'awaiting_payment', 'pending_verification'], true)
            || ($deposit->status === 'expired' && $deposit->expires_at !== null && $deposit->expires_at->gt(now()->subHours($graceHours)));

        if (! $open || ! Cache::add('deposit:throttle:'.$deposit->uuid, 1, max(1, (int) config('deposits.verify.min_interval_seconds', 8)))) {
            return $deposit;
        }

        try {
            return $this->verify($deposit, $source);
        } catch (DepositGatewayException $e) {
            Log::warning('deposit: verify failed', ['deposit' => $deposit->uuid, 'kind' => $e->kind, 'message' => $e->getMessage()]);

            return $deposit;
        }
    }

    /** Authenticated provider webhooks may contain a signed payment result instead of a lookup ID. */
    public function verifyWebhook(Deposit $deposit, WebhookEvent $event): Deposit
    {
        if ($event->verifiedPayment !== null) {
            return $this->settlement->apply($deposit, $event->verifiedPayment, 'webhook');
        }

        return $this->verify($deposit, 'webhook', $event->providerTxId);
    }
}