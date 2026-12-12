<?php

use App\Enums\P2pOrderStatus;

it('allows the buyer and merchant flow to transition to crypto sent', function () {
    expect(P2pOrderStatus::AwaitingCrypto->canTransitionTo(P2pOrderStatus::CryptoSent))->toBeTrue();
});

it('rejects transitions after a P2P order reaches a terminal status', function () {
    expect(P2pOrderStatus::Completed->allowedNext())->toBe([])
        ->and(P2pOrderStatus::Completed->isTerminal())->toBeTrue();

    expect(P2pOrderStatus::PartiallySettled->allowedNext())->toBe([])
        ->and(P2pOrderStatus::PartiallySettled->isTerminal())->toBeTrue();

    expect(P2pOrderStatus::Refunded->allowedNext())->toBe([])
        ->and(P2pOrderStatus::Refunded->isTerminal())->toBeTrue();
});

it('lists disputed and in-progress orders as open', function () {
    expect(P2pOrderStatus::openValues())->toBe([
        'awaiting_crypto',
        'crypto_sent',
        'disputed',
    ]);
});
