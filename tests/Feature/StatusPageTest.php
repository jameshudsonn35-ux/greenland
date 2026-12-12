<?php

it('shows service coverage without claiming unverified availability', function (): void {
    $this->withoutVite();

    $this->get(route('status'))
        ->assertOk()
        ->assertSee('Greenland system status')
        ->assertSee('Live monitoring is not connected yet')
        ->assertSee('Availability is currently unknown')
        ->assertSee('Account access')
        ->assertSee('Marketplace and orders')
        ->assertSee('Payments and payouts')
        ->assertSee('Notifications')
        ->assertSee('Incident history is not available yet')
        ->assertSee('This page does not currently receive automated service checks.')
        ->assertSee('href="/help"', false)
        ->assertDontSee('All systems operational');
});
