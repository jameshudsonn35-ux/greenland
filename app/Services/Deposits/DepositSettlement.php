<?php

namespace App\Services\Deposits;

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\Admin;
use App\Models\Deposit;
use App\Models\FxQuote;
use App\Models\Setting;
use App\Models\User;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The ONLY place that credits a wallet for a deposit. Idempotent: the deposit row is locked, a confirmed
 * deposit is returned untouched, and the ledger key is unique per deposit.
 */
final class DepositSettlement
{
    private const CREDITABLE = ['created', 'awaiting_payment', 'pending_verification', 'expired', 'failed'];

    private const OPEN = ['created', 'awaiting_payment', 'pending_verification'];

    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function apply(Deposit $deposit, VerifiedPayment $payment, string $source): Deposit
    {
        return DB::transaction(function () use ($deposit, $payment, $source): Deposit {
            $d = Deposit::query()->lockForUpdate()->findOrFail($deposit->getKey());
            $d->loadMissing('fxQuote');

            if (in_array($d->status, ['confirmed', 'reversed', 'refunded', 'under_review'], true)) {
                return $d;
            }

            if ($payment->providerTxId !== null && ($d->metadata['provider_tx_id'] ?? null) !== $payment->providerTxId) {
                $d->metadata = array_merge((array) $d->metadata, ['provider_tx_id' => $payment->providerTxId]);
                $d->save();
            }

            if ($payment->outcome === PaymentOutcome::Success) {
                if (! in_array($d->status, self::CREDITABLE, true)) {
                    return $d;
                }

                if ($reason = $this->mismatch($d, $payment)) {
                    $this->review($d, $reason, $payment);

                    return $d;
                }

                if ($reason = $this->conversionMismatch($d)) {
                    $this->review($d, $reason, $payment);

                    return $d;
                }

                $this->credit($d, $source);

                return $d;
            }

            if ($payment->outcome === PaymentOutcome::Failed && in_array($d->status, self::OPEN, true)) {
                $d->forceFill(['status' => 'failed', 'failure_code' => 'gateway_failed'])->save();
            }

            return $d;   // pending / not found: nothing to change yet
        }, attempts: 3);
    }

    /** Marks an unpaid deposit expired. A late payment can still be credited afterwards. */
    public function expireIfDue(Deposit $deposit): Deposit
    {
        return DB::transaction(function () use ($deposit): Deposit {
            $d = Deposit::query()->lockForUpdate()->findOrFail($deposit->getKey());

            if (in_array($d->status, self::OPEN, true) && $d->expires_at !== null && $d->expires_at->isPast()) {
                $d->forceFill(['status' => 'expired', 'failure_code' => 'expired'])->save();
            }

            return $d;
        });
    }

    public function approveManual(Admin $admin, int $depositId, ?string $note = null): Deposit
    {
        return DB::transaction(function () use ($admin, $depositId, $note): Deposit {
            $deposit = Deposit::query()->lockForUpdate()->with(['paymentGateway', 'fxQuote'])->findOrFail($depositId);
            $this->assertManualProofCanBeReviewed($deposit);
            $metadata = (array) $deposit->metadata;
            $metadata['manual_review'] = [
                'decision' => 'approved',
                'reviewed_by' => (int) $admin->getKey(),
                'note' => $note === null ? null : trim($note),
                'at' => now()->toIso8601String(),
            ];
            $deposit->forceFill(['status' => 'awaiting_payment', 'metadata' => $metadata])->save();

            $this->credit($deposit, 'manual_review');

            return $deposit->refresh();
        }, attempts: 3);
    }

    public function rejectManual(Admin $admin, int $depositId, string $note): Deposit
    {
        return DB::transaction(function () use ($admin, $depositId, $note): Deposit {
            $deposit = Deposit::query()->lockForUpdate()->with('paymentGateway')->findOrFail($depositId);
            $this->assertManualProofCanBeReviewed($deposit);
            $metadata = (array) $deposit->metadata;
            $metadata['manual_review'] = [
                'decision' => 'rejected',
                'reviewed_by' => (int) $admin->getKey(),
                'note' => trim($note),
                'at' => now()->toIso8601String(),
            ];
            $deposit->forceFill([
                'status' => 'failed',
                'failure_code' => 'manual_transfer_rejected',
                'metadata' => $metadata,
            ])->save();

            return $deposit->refresh();
        }, attempts: 3);
    }

    private function mismatch(Deposit $d, VerifiedPayment $p): ?string
    {
        if (! hash_equals((string) $d->provider_reference, $p->reference)) {
            return 'reference_mismatch';
        }

        if (strtoupper((string) $p->currency) !== strtoupper((string) $d->currency_code)) {
            return 'currency_mismatch';
        }

        $expected = BigDecimal::of((string) $d->requested_amount)->plus((string) $d->fee_amount);

        if ($p->amount === null || ! is_numeric($p->amount) || ! BigDecimal::of($p->amount)->isEqualTo($expected)) {
            return 'amount_mismatch';
        }

        return null;
    }

    private function conversionMismatch(Deposit $deposit): ?string
    {
        $walletCurrency = strtoupper((string) Setting::get('currency.accounting', 'USD'));
        /** @var FxQuote|null $quote */
        $quote = $deposit->fxQuote;

        if ($quote === null) {
            return strtoupper((string) $deposit->currency_code) === $walletCurrency
                ? null
                : 'conversion_quote_missing';
        }

        if (
            $quote->status !== 'consumed'
            || strtoupper((string) $quote->base_currency) !== $walletCurrency
            || strtoupper((string) $quote->quote_currency) !== strtoupper((string) $deposit->currency_code)
            || ! BigDecimal::of((string) $quote->quote_amount)->isEqualTo((string) $deposit->requested_amount)
            || ! BigDecimal::of((string) $quote->rate)->isPositive()
            || ! BigDecimal::of((string) $quote->base_amount)->isPositive()
        ) {
            return 'conversion_quote_mismatch';
        }

        return null;
    }

    private function credit(Deposit $d, string $source): void
    {
        /** @var FxQuote|null $fxQuote */
        $fxQuote = $d->fxQuote;
        $currency = strtoupper((string) ($fxQuote?->base_currency ?? Setting::get('currency.accounting', 'USD')));
        $user = User::query()->findOrFail($d->user_id);
        $gatewayCurrency = strtoupper((string) $d->currency_code);
        $gatewayRequested = BigDecimal::of((string) $d->requested_amount);
        $gatewayFee = BigDecimal::of((string) $d->fee_amount);
        $gatewayTotal = $gatewayRequested->plus($gatewayFee);
        $requested = MoneyMath::normalize((string) ($fxQuote?->base_amount ?? $gatewayRequested));
        $walletTotal = $fxQuote === null
            ? $gatewayTotal
            : $gatewayTotal->dividedBy((string) $fxQuote->rate, MoneyFormatter::currency($currency)->decimals, RoundingMode::HalfUp);
        $fee = MoneyMath::normalize((string) $walletTotal->minus($requested));
        $total = MoneyMath::normalize((string) $walletTotal);

        $clearing = $this->ledger->systemAccount(WalletAccountType::ProviderClearing, $currency);

        if (! $clearing->allow_negative) {
            $clearing->forceFill(['allow_negative' => true])->save(); // it holds what the gateway owes us
        }

        $wallet = $this->ledger->userAccount($user, WalletAccountType::UserAvailable, $currency, create: true);
        $lines = [
            ['account_id' => (int) $clearing->getKey(), 'debit' => $total, 'credit' => '0', 'memo' => __('Deposit received from gateway :ref', ['ref' => $d->provider_reference])],
            ['account_id' => (int) $wallet->getKey(), 'debit' => '0', 'credit' => $requested, 'memo' => __('Wallet deposit')],
        ];

        if (BigDecimal::of($fee)->isGreaterThan('0')) {
            $fees = $this->ledger->systemAccount(WalletAccountType::PlatformFees, $currency);
            $lines[] = ['account_id' => (int) $fees->getKey(), 'debit' => '0', 'credit' => $fee, 'memo' => __('Deposit fee')];
        }

        $tx = $this->ledger->post(
            idempotencyKey: 'deposit-credit:'.$d->uuid,
            kind: WalletEntryKind::Deposit,
            currency: $currency,
            gross: $total, fee: $fee, net: $requested,
            user: $user, reference: $d,
            description: __('Wallet deposit :ref', ['ref' => $d->provider_reference]),
            lines: $lines,
            metadata: [
                'deposit_uuid' => $d->uuid,
                'provider_reference' => $d->provider_reference,
                'driver' => $d->metadata['driver'] ?? null,
                'payment_currency' => $gatewayCurrency,
                'payment_amount' => (string) $gatewayTotal,
                'fx_quote_uuid' => $fxQuote?->quote_uuid,
            ],
        );

        $d->forceFill([
            'status' => 'confirmed',
            'confirmed_amount' => (string) $gatewayTotal,
            'wallet_transaction_id' => $tx->getKey(),
            'failure_code' => null,
            'verified_webhook_at' => $source === 'webhook' ? now() : $d->verified_webhook_at,
        ])->save();
    }

    private function review(Deposit $d, string $reason, VerifiedPayment $p): void
    {
        $d->forceFill([
            'status' => 'under_review',
            'failure_code' => $reason,
            'metadata' => array_merge((array) $d->metadata, ['review' => [
                'reason' => $reason, 'expected' => (string) BigDecimal::of((string) $d->requested_amount)->plus((string) $d->fee_amount),
                'received' => $p->amount, 'received_currency' => $p->currency, 'at' => now()->toIso8601String(),
            ]]),
        ])->save();

        Log::error('deposit: verified payment does not match, staff review needed', ['deposit' => $d->uuid, 'reason' => $reason]);
    }

    private function assertManualProofCanBeReviewed(Deposit $deposit): void
    {
        $path = data_get($deposit->metadata, 'manual_transfer.proof_path');
        $expectedPrefix = 'deposit-proofs/'.$deposit->uuid.'/';

        if ($deposit->paymentGateway?->driver !== 'manual'
            || ! $deposit->paymentGateway->requires_proof
            || ! $deposit->paymentGateway->deposit_needs_approval
            || $deposit->status !== 'under_review'
            || ! is_string($path)
            || ! str_starts_with($path, $expectedPrefix)
            || ! Storage::disk('local')->exists($path)) {
            throw new RuntimeException('This manual deposit is not ready for review.');
        }
    }
}
