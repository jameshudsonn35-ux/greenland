<?php

use App\Services\Providers\Numbers\Data\NumberProviderCapabilities;

it('rejects a provider poll interval below one second', function (): void {
    expect(fn () => new NumberProviderCapabilities(true, false, minimumPollIntervalSeconds: 0))
        ->toThrow(InvalidArgumentException::class);
});
