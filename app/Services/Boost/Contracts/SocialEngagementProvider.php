<?php

namespace App\Services\Boost\Contracts;

use App\Services\Boost\BoostProviderException;
use App\Services\Boost\Data\PlaceOrderRequest;
use App\Services\Boost\Data\PlaceOrderResult;
use App\Services\Boost\Data\ProviderBalance;
use App\Services\Boost\Data\ProviderOrderStatus;
use App\Services\Boost\Data\ProviderService;

/** One provider's way of fulfilling social engagement orders. Greenland code depends on this, never on a panel. */
interface SocialEngagementProvider
{
    public function slug(): string;

    /** @param 'refill'|'cancel'|'batch_status' $feature */
    public function supports(string $feature): bool;

    /**
     * @return list<ProviderService>
     *
     * @throws BoostProviderException
     */
    public function services(): array;

    /** @throws BoostProviderException */
    public function balance(): ProviderBalance;

    /** Never throws for provider outcomes: inspect the result's outcome. Never retried. */
    public function placeOrder(PlaceOrderRequest $request): PlaceOrderResult;

    /** @throws BoostProviderException */
    public function status(string $providerOrderId): ProviderOrderStatus;

    /**
     * @param  list<string>  $providerOrderIds
     * @return array<string, ProviderOrderStatus|null> null = the provider did not recognise that id
     *
     * @throws BoostProviderException
     */
    public function statuses(array $providerOrderIds): array;

    /**
     * A request, not a refund: poll status afterwards.
     *
     * @param  list<string>  $providerOrderIds
     * @return array<string, bool> true = the provider accepted the cancel request
     *
     * @throws BoostProviderException
     */
    public function cancel(array $providerOrderIds): array;

    /** @return string|null the refill id, or null when the provider refused */
    public function refill(string $providerOrderId): ?string;

        /** @return string|null the provider's own refill status text, or null when it did not recognise the refill */
    public function refillStatus(string $refillId): ?string;
}