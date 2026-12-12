<?php

namespace App\Providers;

use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\DemoWalletReader;
use App\Services\Wallet\LedgerWalletReader;
use Illuminate\Support\ServiceProvider;

class WalletServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WalletReader::class, function ($app) {
            if (($app->isLocal() || $app->runningUnitTests()) && ! setting_bool('payments.wallet_enabled', false)) {
                return new DemoWalletReader;
            }

            return new LedgerWalletReader;
        });
    }
}
