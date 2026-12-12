<?php

use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;

it('rejects incomplete or invalid provider purchase requests', function (): void {
    expect(fn () => new NumberPurchaseRequest('', 'whatsapp', 'GL'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => new NumberPurchaseRequest('request-1', 'whatsapp', 'GL', rentalHours: 0))
        ->toThrow(InvalidArgumentException::class);
});
