<?php

namespace App\Support\Withdrawals;

use App\Support\Deposits\DepositPresenter;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;

/** Plain-language labels for withdrawal and payout-account statuses. */
final class WithdrawalPresenter
{
    public static function label(string $status): string
    {
        return match ($status) {
            'requested' => __('Requested'),
            'pending_review', 'reconciliation_required' => __('Under review'),
            'approved' => __('Approved'),
            'reserved', 'queued' => __('Processing'),
            'submitted', 'pending_provider' => __('Sending'),
            'paid' => __('Paid'),
            'rejected' => __('Declined'),
            'failed' => __('Failed'),
            'canceled' => __('Canceled'),
            'reversed' => __('Reversed'),
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function tone(string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'rejected', 'failed', 'reversed' => 'danger',
            'pending_review', 'reconciliation_required' => 'warning',
            'requested', 'approved', 'reserved', 'queued', 'submitted', 'pending_provider' => 'info',
            default => 'muted',
        };
    }

    public static function toneClass(string $tone): string
    {
        return DepositPresenter::toneClass($tone);
    }

    /** Lucide icon name. */
    public static function icon(string $status): string
    {
        return match ($status) {
            'paid' => 'check',
            'rejected', 'failed', 'reversed', 'canceled' => 'x',
            'pending_review', 'reconciliation_required' => 'info',
            default => 'clock',
        };
    }

    public static function message(string $status): string
    {
        return match ($status) {
            'requested' => __('We received your request.'),
            'pending_review', 'reconciliation_required' => __('Your withdrawal is being reviewed for your security. We will let you know the outcome. You can cancel it while it is in review.'),
            'approved' => __('Your withdrawal was approved and is being prepared.'),
            'reserved', 'queued' => __('Your withdrawal was approved and is waiting to be sent to your account.'),
            'submitted', 'pending_provider' => __('Your money is on its way to your account. This can take a little while.'),
            'paid' => __('Your money was sent to your payout account.'),
            'rejected' => __('We could not approve this withdrawal. The money was returned to your wallet.'),
            'failed' => __('This withdrawal could not be completed. The money was returned to your wallet.'),
            'canceled' => __('You canceled this withdrawal. The money is back in your wallet.'),
            'reversed' => __('This payout was reversed and the money is back in your wallet.'),
            default => '',
        };
    }

    /** Statuses where nothing more will happen. */
    public static function isFinal(string $status): bool
    {
        return in_array($status, ['paid', 'rejected', 'failed', 'canceled', 'reversed'], true);
    }

    /** @return list<array{label: string, state: string}>|null null when a progress tracker makes no sense */
    public static function steps(string $status): ?array
    {
        $current = match ($status) {
            'requested' => 0,
            'pending_review', 'reconciliation_required' => 1,
            'approved', 'reserved', 'queued' => 2,
            'submitted', 'pending_provider' => 3,
            'paid' => 5,
            default => null,
        };

        if ($current === null) {
            return null;
        }

        $labels = [__('Requested'), __('In review'), __('Approved'), __('Sending'), __('Paid')];

        return array_map(fn (string $label, int $i) => [
            'label' => $label,
            'state' => $i < $current ? 'done' : ($i === $current ? 'current' : 'todo'),
        ], $labels, array_keys($labels));
    }

    public static function accountLabel(string $status): string
    {
        return match ($status) {
            'verified' => __('Verified'),
            'unverified', 'verification_pending' => __('Awaiting verification'),
            'suspended' => __('Suspended'),
            'rejected' => __('Not accepted'),
            'disabled' => __('Disabled'),
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function accountTone(string $status): string
    {
        return match ($status) {
            'verified' => 'success',
            'unverified', 'verification_pending' => 'warning',
            'suspended', 'rejected' => 'danger',
            default => 'muted',
        };
    }

    public static function ref(string $uuid): string
    {
        return strtoupper(substr($uuid, 0, 8));
    }

    public static function money(mixed $amount, string $currency): string
    {
        return MoneyFormatter::format(MoneyMath::normalize((string) $amount), $currency);
    }
}