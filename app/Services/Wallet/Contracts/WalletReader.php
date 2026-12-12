<?php

namespace App\Services\Wallet\Contracts;

use App\Enums\WalletPeriod;
use App\Enums\WalletTab;
use App\Models\User;
use App\Services\Wallet\Data\WalletOverview;
use App\Services\Wallet\Data\WalletRow;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Read-only view of a user's wallet. Implementations must scope everything to $user
 * and must always return at least one currency, even for a brand-new account.
 */
interface WalletReader
{
    /** Unknown or null $currency falls back to the user's default wallet currency. */
    public function overview(User $user, ?string $currency = null): WalletOverview;

    /** @return LengthAwarePaginator<int, WalletRow> Newest first. */
    public function history(
        User $user,
        string $currency,
        WalletTab $tab,
        WalletPeriod $period,
        int $page,
        int $perPage,
    ): LengthAwarePaginator;
}