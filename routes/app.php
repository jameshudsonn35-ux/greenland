<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\GiftCards\GiftCardOrderController;
use App\Http\Controllers\Wallet\DepositController;
use App\Http\Controllers\Wallet\WithdrawalController;
use App\Http\Controllers\WebsiteProjectDeliverableController;
use App\Livewire\BillPayments\BillPaymentsHub;
use App\Livewire\Boost\BoostNew;
use App\Livewire\Boost\BoostOrders;
use App\Livewire\Boost\BoostOrderShow;
use App\Livewire\Gifts\Index as GiftsIndex;
use App\Livewire\Marketplace\SavedListings;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Notifications\NotificationIndex;
use App\Livewire\Numbers\NumbersHub;
use App\Livewire\Orders\Index as OrdersIndex;
use App\Livewire\P2p\Orders as P2pOrders;
use App\Livewire\P2p\OrderShow;
use App\Livewire\Premium\Index as PremiumIndex;
use App\Livewire\Proxies\ProxiesHub;
use App\Livewire\Proxies\ProxyOrderShow;
use App\Livewire\Referrals\Overview as ReferralsOverview;
use App\Livewire\Support\Overview as SupportOverview;
use App\Livewire\Topups\TopupsHub;
use App\Livewire\Wallet\Overview as WalletOverview;
use App\Livewire\Websites\Marketplace as WebsiteMarketplace;
use App\Livewire\Websites\PackageShow as WebsitePackageShow;
use App\Livewire\Websites\Projects as WebsiteProjects;
use App\Livewire\Websites\ProjectShow as WebsiteProjectShow;
use App\Livewire\Websites\RequestWebsite as WebsiteRequest;
use Illuminate\Support\Facades\Route;

// Authenticated application pages
Route::middleware(['auth', 'email.verified.when.required'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('wallet', WalletOverview::class)->name('wallet');
    Route::get('referrals', ReferralsOverview::class)->name('referral');
    Route::get('app/support', SupportOverview::class)->name('support.index');
    Route::get('app/p2p/orders', P2pOrders::class)->name('p2p.orders');
    Route::get('app/p2p/orders/{reference}', OrderShow::class)
        ->where('reference', '[A-Za-z0-9-]{8,20}')
        ->name('p2p.order');
    Route::get('app/websites', WebsiteMarketplace::class)->name('websites.index');
    Route::get('app/websites/projects', WebsiteProjects::class)->name('websites.projects');
    Route::get('app/websites/projects/{reference}', WebsiteProjectShow::class)
        ->where('reference', '[A-Z0-9]{8,24}')
        ->name('websites.project');
    Route::get('app/websites/projects/{reference}/deliverables/{file}', WebsiteProjectDeliverableController::class)
        ->where('reference', '[A-Z0-9]{8,24}')
        ->whereNumber('file')
        ->name('websites.project.deliverable');
    Route::get('app/websites/request', WebsiteRequest::class)->name('websites.request');
    Route::get('app/websites/{slug}', WebsitePackageShow::class)
        ->where('slug', '[a-z0-9][a-z0-9-]{0,189}')
        ->name('websites.show');
    Route::get('app/domains', [DomainSearchController::class, 'app'])->name('domains.app.index');
    Route::get('app/domains/checkout', [DomainSearchController::class, 'checkout'])
        ->name('domains.checkout');
    Route::post('app/domains/checkout', [DomainSearchController::class, 'storeCheckout'])
        ->middleware('throttle:domain-checkout')
        ->name('domains.checkout.store');
    Route::view('app/gift-cards', 'gift-cards.app')->name('giftcards');
    Route::view('app/gift-cards/orders', 'gift-cards.orders')->name('giftcards.orders');
    Route::get('app/gift-cards/orders/{uuid}', [GiftCardOrderController::class, 'show'])->whereUuid('uuid')->name('giftcards.order.show');
    Route::post('app/gift-cards/orders/{uuid}/deliver', [GiftCardOrderController::class, 'deliver'])->whereUuid('uuid')->name('giftcards.order.deliver');
    Route::post('app/gift-cards/orders/{uuid}/reveal', [GiftCardOrderController::class, 'reveal'])->whereUuid('uuid')->name('giftcards.order.reveal');
    Route::post('app/gift-cards/orders/{uuid}/confirm', [GiftCardOrderController::class, 'confirm'])->whereUuid('uuid')->name('giftcards.order.confirm');
    Route::post('app/gift-cards/orders/{uuid}/cancel', [GiftCardOrderController::class, 'cancel'])->whereUuid('uuid')->name('giftcards.order.cancel');
    Route::get('app/notifications', NotificationIndex::class)->name('notifications');
    Route::get('app/orders', OrdersIndex::class)->name('orders');
    Route::get('app/premium', PremiumIndex::class)->name('premium');
    Route::get('app/gifting', GiftsIndex::class)->name('gift.index');
    Route::get('app/saved', SavedListings::class)->name('saved');
    Route::get('app/numbers', NumbersHub::class)->name('numbers.index');
    Route::get('app/proxies/orders/{reference}', ProxyOrderShow::class)
        ->where('reference', 'PRX-[0-9]{6}-[A-Z0-9]{8}')
        ->name('proxies.orders.show');
    Route::get('app/proxies', ProxiesHub::class)->name('proxies.index');
    Route::get('app/top-ups', TopupsHub::class)->name('topups.index');
    Route::get('app/bill-payments', BillPaymentsHub::class)->name('bill-payments.index');
    Route::get('app/boost', BoostNew::class)->name('boost.new');
    Route::get('app/boost/orders', BoostOrders::class)->name('boost.orders');
    Route::get('app/boost/orders/{number}', BoostOrderShow::class)->where('number', '[A-Za-z0-9-]+')->name('boost.orders.show');
    Route::get('app/messages', MessagesIndex::class)->name('messages');
    Route::get('app/messages/conversations', MessagesIndex::class)->name('marketplace.conversations.index');
    Route::get('app/messages/conversations/{conversation}', MessagesIndex::class)
        ->whereUlid('conversation')
        ->name('marketplace.conversations.show');

    Route::prefix('app/wallet/deposits')->name('wallet.deposit.')->group(function () {
        Route::get('/', [DepositController::class, 'index'])->name('index');
        Route::get('history', [DepositController::class, 'history'])->name('history');
        Route::post('quote', [DepositController::class, 'quote'])->middleware('throttle:60,1')->name('quote');
        Route::post('/', [DepositController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::post('{deposit}/manual-proof', [DepositController::class, 'submitManualProof'])
            ->where('deposit', '[0-9a-fA-F-]{36}')
            ->middleware('throttle:10,1')
            ->name('manual-proof');
        Route::post('{deposit}/braintree/charge', [DepositController::class, 'chargeBraintree'])
            ->where('deposit', '[0-9a-fA-F-]{36}')
            ->middleware('throttle:10,1')
            ->name('braintree.charge');
        Route::get('{deposit}', [DepositController::class, 'show'])->where('deposit', '[0-9a-fA-F-]{36}')->name('show');
        Route::get('{deposit}/status', [DepositController::class, 'status'])->middleware('throttle:60,1')->where('deposit', '[0-9a-fA-F-]{36}')->name('status');
    });

    Route::prefix('app/wallet/withdrawals')->name('wallet.withdraw.')->group(function () {
        Route::get('/', [WithdrawalController::class, 'index'])->name('index');
        Route::get('history', [WithdrawalController::class, 'history'])->name('history');
        Route::post('quote', [WithdrawalController::class, 'quote'])->middleware('throttle:60,1')->name('quote');
        Route::post('/', [WithdrawalController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::post('accounts', [WithdrawalController::class, 'addAccount'])->middleware('throttle:10,1')->name('accounts.store');
        Route::post('accounts/{account}/default', [WithdrawalController::class, 'setDefault'])->whereNumber('account')->middleware('throttle:20,1')->name('accounts.default');
        Route::post('accounts/{account}/remove', [WithdrawalController::class, 'removeAccount'])->whereNumber('account')->middleware('throttle:10,1')->name('accounts.remove');
        Route::get('{withdrawal}', [WithdrawalController::class, 'show'])->where('withdrawal', '[0-9a-fA-F-]{36}')->name('show');
        Route::post('{withdrawal}/cancel', [WithdrawalController::class, 'cancel'])->where('withdrawal', '[0-9a-fA-F-]{36}')->middleware('throttle:10,1')->name('cancel');
    });

    $appPageRoutes = [
        'gaming.index' => ['app/gaming', 'Gaming and entertainment'],
        'freelance.index' => ['app/freelance', 'Freelance services'],
        'business-packages.index' => ['app/business-packages', 'Business packages'],
        'business-tools.index' => ['app/business-tools', 'Business tools'],
        'orders.show' => ['app/orders/{order}', 'Order'],
    ];

    foreach ($appPageRoutes as $routeName => [$uri, $pageTitle]) {
        Route::view($uri, 'app.route-placeholder', [
            'pageTitle' => $pageTitle,
            'routeName' => $routeName,
        ])->name($routeName);
    }
});
