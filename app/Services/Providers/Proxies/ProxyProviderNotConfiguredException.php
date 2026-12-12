<?php

namespace App\Services\Providers\Proxies;

use RuntimeException;

/** Messages name the env variable, never a secret value. */
final class ProxyProviderNotConfiguredException extends RuntimeException
{
    public static function unknownApi(string $api): self
    {
        return new self("Unknown proxy provider API \"{$api}\". Add it to config/proxies.php.");
    }

    public static function missingCredential(string $api, string $envName): self
    {
        return new self("Proxy provider API \"{$api}\" is missing the environment variable {$envName}.");
    }

    public static function notUsable(string $api, string $reason): self
    {
        return new self("Proxy provider API \"{$api}\" is not usable: {$reason}.");
    }
}