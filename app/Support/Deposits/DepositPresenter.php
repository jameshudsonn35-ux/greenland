<?php

namespace App\Support\Deposits;

use App\Models\Deposit;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;

/** Plain-language labels for deposit statuses. */
final class DepositPresenter
{
    public static function label(string $status): string
    {
        return match ($status) {
            'created' => __('Starting'),
            'awaiting_payment' => __('Awaiting payment'),
            'pending_verification' => __('Verifying'),
            'confirmed' => __('Completed'),
            'failed' => __('Failed'),
            'expired' => __('Expired'),
            'under_review' => __('Under review'),
            'reversed' => __('Reversed'),
            'refunded' => __('Refunded'),
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function tone(string $status): string
    {
        return match ($status) {
            'confirmed' => 'success',
            'failed' => 'danger',
            'awaiting_payment', 'under_review' => 'warning',
            'pending_verification', 'refunded' => 'info',
            default => 'muted',
        };
    }

    public static function toneClass(string $tone): string
    {
        return match ($tone) {
            'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
            'danger' => 'bg-red-500/10 text-red-600 dark:text-red-400',
            'info' => 'bg-primary-soft text-primary',
            default => 'bg-line/40 text-muted',
        };
    }

    /** Lucide icon name. */
    public static function icon(string $status): string
    {
        return match ($status) {
            'confirmed' => 'check',
            'failed', 'expired', 'reversed' => 'x',
            'under_review' => 'info',
            default => 'clock',
        };
    }

    public static function message(string $status): string
    {
        return match ($status) {
            'created' => __('We are setting up your payment.'),
            'awaiting_payment' => __('Complete your payment on the secure page. This page updates by itself once we hear back.'),
            'pending_verification' => __('We are confirming your payment with the provider. This usually takes under a minute.'),
            'confirmed' => __('Your payment was confirmed and your wallet has been credited.'),
            'failed' => __('The payment was not completed, so nothing was added to your wallet.'),
            'expired' => __('We did not receive a payment in time. If you already paid, it will still be added once the provider confirms it.'),
            'under_review' => __('We received a payment that needs a quick check by our team. Your money is safe and you do not need to pay again.'),
            'reversed' => __('This payment was reversed.'),
            'refunded' => __('This payment was refunded.'),
            default => '',
        };
    }

    /** Statuses where the page does not need to keep asking the gateway. */
    public static function isFinal(string $status): bool
    {
        return in_array($status, ['confirmed', 'failed', 'expired', 'under_review', 'reversed', 'refunded'], true);
    }

    public static function money(mixed $amount, string $currency): string
    {
        return MoneyFormatter::format(MoneyMath::normalize((string) $amount), $currency);
    }

    public static function walletCredit(Deposit $deposit): string
    {
        $quote = $deposit->fxQuote;

        return self::money(
            $quote?->base_amount ?? $deposit->requested_amount,
            (string) ($quote?->base_currency ?? $deposit->currency_code),
        );
    }
}