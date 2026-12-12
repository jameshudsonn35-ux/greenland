<?php

namespace App\Services\Deposits;

use App\Models\PaymentGateway;
use App\Services\Deposits\Contracts\DepositGateway;
use App\Services\Providers\ProviderCredentials;

final class DepositGatewayManager
{
    public function __construct(private readonly ProviderCredentials $credentials) {}

    public function supports(PaymentGateway $gateway): bool
    {
        $class = config('deposits.drivers.'.$gateway->driver);

        return is_string($class) && is_subclass_of($class, DepositGateway::class);
    }

    /** @throws DepositGatewayException */
    public function adapter(PaymentGateway $gateway): DepositGateway
    {
        if (! $this->supports($gateway)) {
            throw DepositGatewayException::config("Unsupported payment driver [{$gateway->driver}].");
        }

        $account = $gateway->providerAccount;

        if ($account === null) {
            throw DepositGatewayException::config('This gateway has no provider account.');
        }

        $account->loadMissing('provider');

        if ($account->environment !== $gateway->mode->value) {
            throw DepositGatewayException::config('The provider account environment does not match the gateway mode.');
        }

        $class = (string) config('deposits.drivers.'.$gateway->driver);

        return new $class($account, $gateway, $this->credentials);
    }
}