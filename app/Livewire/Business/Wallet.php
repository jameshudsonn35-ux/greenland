<?php

namespace App\Livewire\Business;

use App\Livewire\Wallet\Overview as WalletOverview;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.app', ['title' => 'Business wallet'])]
#[Title('Business wallet')]
final class Wallet extends WalletOverview
{
    public function render(): View
    {
        $seller = auth()->user();

        abort_unless(
            $seller instanceof User
                && $seller->activeSellerSubscription() !== null
                && $seller->sellerProfile()->exists(),
            403,
        );

        return parent::render()->with('businessWorkspace', true);
    }

    protected function links(): array
    {
        $links = parent::links();
        $links['withdraw'] = route('seller.payouts.index');

        return $links;
    }
}
