<?php

namespace App\Observers;

use App\Models\Deposit;
use App\Notifications\DepositNotification;

final class DepositObserver
{
    public function updated(Deposit $deposit): void
    {
        if (! $deposit->wasChanged('status')) {
            return;
        }

        $event = match ($deposit->status) {
            'confirmed', 'failed', 'expired', 'under_review', 'refunded' => $deposit->status,
            default => null,
        };

        if ($event !== null) {
            DepositNotification::sendForStatusChange($deposit, $event);
        }
    }
}
