<?php

namespace App\Livewire\GiftCards;

use App\Enums\GiftCardOfferStatus;
use App\Enums\KycSubjectType;
use App\Enums\OrderStatus;
use App\Models\GiftCardOffer;
use App\Models\Order;
use App\Models\User;
use App\Services\GiftCards\GiftCardOfferService;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Gift-card merchant profile'])]
final class MerchantProfile extends Component
{
    public function render(
        GiftCardOfferService $offers,
        OrderPaymentHandler $payments,
    ): View {
        $user = $this->currentUser();
        $storeProfile = $user->sellerProfile()->firstOrFail();
        $offerCounts = GiftCardOffer::query()
            ->where('user_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $orderCounts = Order::query()
            ->where('seller_id', $user->getKey())
            ->where('metadata->source', 'gift_card')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $requiresSellerVerification = setting_bool('merchant_requires_kyc', true)
            && ! $user->hasCurrentKycVerification(KycSubjectType::Business);
        $checkoutAvailable = $payments->isAvailable() && setting_bool('payments.checkout_enabled', false);

        return view('livewire.gift-cards.merchant-profile', [
            'user' => $user,
            'storeProfile' => $storeProfile,
            'storeUrl' => route('store.show', ['slug' => $storeProfile->slug]),
            'accountSettingsUrl' => route('profile.edit'),
            'storeSettingsUrl' => route('seller.settings'),
            'emailVerified' => $user->email_verified_at !== null,
            'hasPaidListingsAccess' => $offers->hasPaidGiftCardListingsAccess($user),
            'requiresSellerVerification' => $requiresSellerVerification,
            'checkoutAvailable' => $checkoutAvailable,
            'activeOfferCount' => (int) $offerCounts->get(GiftCardOfferStatus::Active->value, 0),
            'totalOfferCount' => (int) $offerCounts->sum(),
            'awaitingDeliveryCount' => (int) $orderCounts->get(OrderStatus::Paid->value, 0),
            'completedOrderCount' => (int) $orderCounts->get(OrderStatus::Completed->value, 0),
        ]);
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
