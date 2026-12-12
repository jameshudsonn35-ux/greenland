<?php

use App\Livewire\BillPayments\BillPaymentsHub;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests to the sign-in page', function (): void {
    $this->get(route('bill-payments.index'))
        ->assertRedirect(route('login'));
});

it('shows the closed state without offering payment actions', function (): void {
    config(['bill-payments.checkout_enabled' => false]);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->get(route('bill-payments.index'))
        ->assertOk()
        ->assertSee('Pay bills with confidence')
        ->assertSee('Bill payments are not available yet')
        ->assertSee('Verified bill services will appear here');

    Livewire::actingAs($buyer)
        ->test(BillPaymentsHub::class)
        ->assertSet('checkoutEnabled', false)
        ->assertDontSee('Pay bill securely');
});
