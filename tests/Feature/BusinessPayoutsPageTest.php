<?php

it('shows the business payout guide and provider-dependent availability', function (): void {
    $this->withoutVite();

    $this->get(route('business.payouts'))
        ->assertOk()
        ->assertSee('A clearer path from sale to payout.')
        ->assertSee('From request to confirmed result.')
        ->assertSee('Reconcile the result')
        ->assertSee('Supported destinations, currencies, limits, fees and processing times depend on the approved payout provider')
        ->assertSee('it does not initiate or guarantee a payout.');
});
