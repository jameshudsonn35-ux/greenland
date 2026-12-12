<?php

use App\Http\Controllers\Marketplace\MarketplaceOrderController;
use App\Http\Controllers\Marketplace\SellerStoreController;
use App\Http\Controllers\Wallet\WithdrawalController;
use App\Livewire\Business\Analytics as BusinessAnalytics;
use App\Livewire\Business\Conversations as BusinessConversations;
use App\Livewire\Business\Dashboard as BusinessDashboard;
use App\Livewire\Business\Onboarding as BusinessOnboarding;
use App\Livewire\Business\Orders\Index as BusinessOrders;
use App\Livewire\Business\Plan as BusinessPlan;
use App\Livewire\Business\ProductForm as BusinessProductForm;
use App\Livewire\Business\Products as BusinessProducts;
use App\Livewire\Business\Reviews as BusinessReviews;
use App\Livewire\Business\StoreSettings as BusinessStoreSettings;
use App\Livewire\Business\Stories as BusinessStories;
use App\Livewire\Business\Wallet as BusinessWallet;
use App\Livewire\GiftCards\MerchantOffers;
use App\Livewire\GiftCards\MerchantOrders;
use App\Livewire\GiftCards\MerchantProfile as GiftCardMerchantProfile;
use App\Livewire\Identity\Verification as IdentityVerification;
use App\Livewire\P2p\MerchantAds;
use App\Livewire\P2p\MerchantProfile;
use App\Livewire\P2p\Orders as P2pOrders;
use App\Livewire\P2p\OrderShow;
use Illuminate\Support\Facades\Route;

Route::prefix('app/business')
    ->middleware(['auth', 'email.verified.when.required'])
    ->group(function () {
        Route::get('onboarding', BusinessOnboarding::class)->name('seller.onboarding');
        Route::get('verification', IdentityVerification::class)
            ->defaults('scope', 'business')
            ->middleware('business.account')
            ->name('merchant.kyc');

        Route::middleware('business.account')->group(function () {
            Route::get('/', BusinessDashboard::class)->name('seller.dashboard');
            Route::get('p2p/orders', P2pOrders::class)->name('merchant.p2p.orders');
            Route::get('p2p/orders/{reference}', OrderShow::class)
                ->where('reference', '[A-Za-z0-9-]{8,20}')
                ->name('merchant.p2p.order');
            Route::get('p2p/profile', MerchantProfile::class)->name('merchant.p2p.profile');
            Route::get('p2p/ads', MerchantAds::class)->name('merchant.p2p.ads');
            Route::get('gift-cards/profile', GiftCardMerchantProfile::class)->name('seller.giftcards.profile');
            Route::get('gift-cards/offers', MerchantOffers::class)->name('giftcards.merchant-offers');
            Route::get('gift-cards/orders', MerchantOrders::class)->name('seller.giftcards.orders');
            Route::get('store/profile', [SellerStoreController::class, 'owner'])->name('seller.profile.edit');
            Route::get('products/create', BusinessProductForm::class)->name('seller.products.create');
            Route::get('products/{product}/edit', BusinessProductForm::class)
                ->whereNumber('product')
                ->name('seller.products.edit');
            Route::get('products', BusinessProducts::class)->name('seller.products.index');
            Route::get('settings', BusinessStoreSettings::class)->name('seller.settings');
            Route::get('orders', BusinessOrders::class)->name('seller.orders.index');
            Route::get('conversations', BusinessConversations::class)->name('seller.conversations.index');
            Route::get('reviews', BusinessReviews::class)->name('seller.reviews.index');
            Route::get('wallet', BusinessWallet::class)->name('seller.wallet');
            Route::get('plan', BusinessPlan::class)->name('seller.plan');
            Route::get('stories', BusinessStories::class)->name('seller.stories.index');

            Route::prefix('payouts')->name('seller.payouts.')->group(function () {
                Route::get('/', [WithdrawalController::class, 'index'])->name('index');
                Route::get('history', [WithdrawalController::class, 'history'])->name('history');
                Route::post('quote', [WithdrawalController::class, 'quote'])->middleware('throttle:60,1')->name('quote');
                Route::post('/', [WithdrawalController::class, 'store'])->middleware('throttle:10,1')->name('store');
                Route::post('accounts', [WithdrawalController::class, 'addAccount'])->middleware('throttle:10,1')->name('accounts.store');
                Route::post('accounts/{account}/default', [WithdrawalController::class, 'setDefault'])
                    ->whereNumber('account')
                    ->middleware('throttle:20,1')
                    ->name('accounts.default');
                Route::post('accounts/{account}/remove', [WithdrawalController::class, 'removeAccount'])
                    ->whereNumber('account')
                    ->middleware('throttle:10,1')
                    ->name('accounts.remove');
                Route::get('{withdrawal}', [WithdrawalController::class, 'show'])
                    ->where('withdrawal', '[0-9a-fA-F-]{36}')
                    ->name('show');
                Route::post('{withdrawal}/cancel', [WithdrawalController::class, 'cancel'])
                    ->where('withdrawal', '[0-9a-fA-F-]{36}')
                    ->middleware('throttle:10,1')
                    ->name('cancel');
            });

            Route::middleware('throttle:marketplace')->group(function () {
                Route::get('orders/{uuid}', [MarketplaceOrderController::class, 'show'])
                    ->whereUuid('uuid')
                    ->name('seller.orders.show');
                Route::post('orders/{uuid}/deliver', [MarketplaceOrderController::class, 'deliver'])
                    ->whereUuid('uuid')
                    ->name('seller.orders.deliver');
                Route::post('orders/{uuid}/messages', [MarketplaceOrderController::class, 'sendMessage'])
                    ->whereUuid('uuid')
                    ->name('seller.orders.messages.store');
            });

            Route::get('analytics', BusinessAnalytics::class)->name('seller.analytics');
        });
    });
