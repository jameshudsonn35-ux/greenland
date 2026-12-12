<?php

use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\Marketplace\MarketplaceController;
use App\Http\Controllers\Marketplace\MarketplaceOrderController;
use App\Http\Controllers\Marketplace\SellerStoreController;
use App\Http\Controllers\P2p\P2pBoardController;
use App\Http\Controllers\Page\BusinessController;
use App\Http\Controllers\Page\BusinessPayoutsController;
use App\Http\Controllers\Page\CryptoP2pController;
use App\Http\Controllers\Page\HelpController;
use App\Http\Controllers\Page\HomeController;
use App\Http\Controllers\Page\LegalPolicyController;
use App\Http\Controllers\Page\PricingController;
use App\Http\Controllers\Page\SafetyController;
use App\Http\Controllers\Page\ServiceCategoryController;
use App\Http\Controllers\Page\ServicesController;
use App\Http\Controllers\Page\StatusController;
use Illuminate\Support\Facades\Route;

// Public website pages
Route::get('/', HomeController::class)->name('home');
Route::get('/business', BusinessController::class)->name('business');
Route::get('/business/payouts', BusinessPayoutsController::class)->name('business.payouts');
Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/status', StatusController::class)->name('status');
Route::get('/crypto-p2p', CryptoP2pController::class)->name('crypto-p2p');
Route::get('/safety', SafetyController::class)->name('safety');
Route::get('/services', ServicesController::class)->name('services');
Route::get('/help', HelpController::class)->name('help.index');
Route::get('/legal', [LegalPolicyController::class, 'index'])->name('legal.index');
Route::get('/legal/{slug}', [LegalPolicyController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('legal.show');
Route::get('/services/{category}', ServiceCategoryController::class)
    ->where('category', '[a-z]+(?:-[a-z]+)*')
    ->name('services.category');

// Legacy service aliases and marketplace entry points
Route::redirect('/numbers', '/services/numbers');
Route::redirect('/esim', '/services/esim');
Route::middleware('throttle:marketplace')->group(function () {
    Route::view('/giftcards', 'gift-cards.index')->name('giftcards.marketplace');
    Route::view('/giftcards/how-it-works', 'gift-cards.help')->name('giftcards.help');
});
Route::redirect('/proxies', '/services/proxies');
Route::get('/domains', [DomainSearchController::class, 'index'])->name('domains.index');
Route::get('/domains/plan', [DomainSearchController::class, 'plan'])
    ->middleware('throttle:domain-search')
    ->name('domains.plan');
Route::post('/domains/check', [DomainSearchController::class, 'check'])
    ->middleware('throttle:domain-check')
    ->name('domains.check');
Route::redirect('/websites', '/services/websites');
Route::redirect('/freelance', '/services/freelance');
Route::redirect('/topups', '/services/top-ups');

// Marketplace catalogue and order routes
Route::middleware('throttle:marketplace')->prefix('marketplace')->group(function () {
    $slug = '(?!orders$)[a-z0-9][a-z0-9-]{0,190}';
    Route::get('/', [MarketplaceController::class, 'index'])->name('marketplace.index');

    Route::middleware('auth')->prefix('orders')->group(function () {
        Route::get('{uuid}', [MarketplaceOrderController::class, 'show'])->whereUuid('uuid')->name('marketplace.order.show');
        Route::post('{uuid}/complete', [MarketplaceOrderController::class, 'complete'])->whereUuid('uuid')->name('marketplace.order.complete');
        Route::post('{uuid}/refund', [MarketplaceOrderController::class, 'refund'])->whereUuid('uuid')->name('marketplace.order.refund');
        Route::post('{uuid}/messages', [MarketplaceOrderController::class, 'sendMessage'])->whereUuid('uuid')->name('marketplace.order.messages.store');
        Route::post('{uuid}/reviews', [MarketplaceOrderController::class, 'submitReview'])->whereUuid('uuid')->name('marketplace.order.reviews.store');
        Route::post('{uuid}/reports', [MarketplaceOrderController::class, 'reportSeller'])->whereUuid('uuid')->name('marketplace.order.reports.store');
    });

    Route::get('{slug}/sign-in', [MarketplaceController::class, 'signIn'])->where('slug', $slug)->name('marketplace.sign-in');
    Route::get('{slug}', [MarketplaceController::class, 'show'])->where('slug', $slug)->name('marketplace.show');
});

// Public peer-to-peer board and seller storefront
Route::get('p2p', P2pBoardController::class)
    ->middleware('throttle:120,1')
    ->name('p2p.market');
Route::view('p2p/how-it-works', 'p2p.help')->name('p2p.help');

Route::get('/store/{slug}', [SellerStoreController::class, 'show'])
    ->middleware('throttle:marketplace')
    ->where('slug', '[a-z0-9][a-z0-9-]{0,120}')
    ->name('store.show');
