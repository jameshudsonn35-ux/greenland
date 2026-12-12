<?php

namespace App\Services\Fx\Contracts;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;

interface FxRateProvider
{
    public function slug(): string;

    public function label(): string;

    /** False when the provider needs an API key and none is set in .env. */
    public function isConfigured(): bool;

    public function minIntervalMinutes(): int;

    public function supportsBase(string $base): bool;

    /** Base to request when the platform base is not supported (cross-converted afterwards). */
    public function fallbackBase(): string;

    /** @throws FxProviderException */
    public function fetch(string $base): FxRateResult;
}