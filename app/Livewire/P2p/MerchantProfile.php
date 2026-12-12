<?php

namespace App\Livewire\P2p;

use App\Enums\P2pAdStatus;
use App\Enums\P2pOrderStatus;
use App\Models\P2pAd;
use App\Models\P2pOrder;
use App\Models\User;
use App\Services\P2p\P2pMerchantManagementService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'P2P merchant profile'])]
class MerchantProfile extends Component
{
    public string $displayName = '';

    public bool $acceptTerms = false;

    public function mount(): void
    {
        $user = $this->currentUser();
        $merchant = $user->p2pMerchant()->first();

        $this->displayName = (string) ($merchant?->display_name
            ?? $user->sellerProfile()->value('store_name')
            ?? $user->name);
        $this->acceptTerms = $merchant?->terms_accepted_at !== null;
    }

    public function saveProfile(P2pMerchantManagementService $merchants): void
    {
        $merchant = $this->currentUser()->p2pMerchant()->first();
        $needsTermsAcceptance = $merchant?->terms_accepted_at === null;

        $validated = $this->validate([
            'displayName' => ['required', 'string', 'max:60'],
            'acceptTerms' => $needsTermsAcceptance ? ['accepted'] : ['boolean'],
        ], [
            'acceptTerms.accepted' => __('Accept the P2P seller terms before continuing.'),
        ]);

        $merchant = $merchants->saveProfile(
            $this->currentUser(),
            $validated['displayName'],
            (bool) $validated['acceptTerms'],
        );

        $this->displayName = $merchant->display_name;
        $this->acceptTerms = $merchant->terms_accepted_at !== null;
        $this->dispatch('toast', type: 'success', message: __('P2P merchant profile saved.'));
    }

    public function render(): View
    {
        $user = $this->currentUser();
        $merchant = $user->p2pMerchant()->first();
        $adCounts = P2pAd::query()
            ->where('user_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $orderCounts = P2pOrder::query()
            ->where('merchant_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('livewire.p2p.merchant-profile', [
            'user' => $user,
            'merchant' => $merchant,
            'activeAdCount' => (int) $adCounts->get(P2pAdStatus::Active->value, 0),
            'totalAdCount' => (int) $adCounts->sum(),
            'openOrderCount' => collect(P2pOrderStatus::openValues())
                ->sum(fn (string $status): int => (int) $orderCounts->get($status, 0)),
        ]);
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
