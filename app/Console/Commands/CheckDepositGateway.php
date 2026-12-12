<?php

namespace App\Console\Commands;

use App\Models\PaymentGateway;
use App\Services\Deposits\DepositCatalog;
use App\Services\Deposits\DepositGatewayException;
use App\Services\Deposits\DepositGatewayManager;
use Illuminate\Console\Command;

class CheckDepositGateway extends Command
{
    protected $signature = 'deposits:check {slug} {--activate : Activate the gateway if every check passes}';

    protected $description = 'Check that a payment gateway is safely configured, and optionally activate it';

    public function handle(DepositGatewayManager $manager, DepositCatalog $catalog): int
    {
        $gateway = PaymentGateway::query()->with(['provider', 'providerAccount'])->where('slug', $this->argument('slug'))->first();

        if (! $gateway) {
            $this->error('No gateway with that slug. Run PaymentGatewaySeeder first.');

            return self::FAILURE;
        }

        $currencies = $catalog->currencySettings();
        $codes = array_map('strtoupper', array_filter((array) $gateway->supported_currencies, 'is_string'));
        $checks = [
            ['Driver is supported', $manager->supports($gateway)],
            ['Provider exists and is enabled', (bool) $gateway->provider?->is_enabled],
            ['Provider is not in maintenance', $gateway->provider && ! $gateway->provider->in_maintenance],
            ['Provider account is linked', $gateway->providerAccount !== null],
            ['Production needs a recorded commercial approval', $gateway->mode->value === 'sandbox' || $gateway->provider?->commercial_approved_at !== null],
            ['At least one currency is enabled for deposits', collect($codes)->contains(fn ($c) => $currencies->has($c))],
        ];

        $enabledCodes = collect($codes)->filter(fn ($c) => $currencies->has($c));
        $checks[] = [
            'Minimum and maximum deposit are set for every enabled currency',
            $enabledCodes->isNotEmpty() && $enabledCodes->every(function ($c) use ($gateway, $currencies, $catalog) {
                $l = $catalog->limits($gateway, $currencies->get($c));

                return $l['min'] !== null && $l['max'] !== null;
            }),
        ];

        $ready = false;
        $detail = '';

        try {
            $manager->adapter($gateway)->assertReady();
            $ready = true;
        } catch (DepositGatewayException $e) {
            $detail = $e->getMessage();
        }

        $checks[] = ['Credentials are set and match the gateway mode'.($detail ? " ({$detail})" : ''), $ready];
        $this->table(['Check', 'Result'], array_map(fn ($c) => [$c[0], $c[1] ? 'OK' : 'FAIL'], $checks));

        $ok = ! in_array(false, array_column($checks, 1), true);

        if (! $ok) {
            $this->error('Not ready. Fix the failed checks first.');

            return self::FAILURE;
        }

        if ($this->option('activate')) {
            $gateway->forceFill(['is_active' => true])->save();
            $this->info("'{$gateway->slug}' is now active.");
        } else {
            $this->info('All checks passed. Run again with --activate to switch it on.');
        }

        return self::SUCCESS;
    }
}