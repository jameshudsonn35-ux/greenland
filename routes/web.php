<?php

use App\Http\Controllers\Payments\DepositWebhookController;
use App\Http\Controllers\Wallet\DepositController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/public.php';
require __DIR__.'/app.php';
require __DIR__.'/business.php';

require __DIR__.'/settings.php';

Route::middleware('auth:admin')
    ->get('admin/deposits/{deposit}/proof', [DepositController::class, 'downloadManualProof'])
    ->where('deposit', '[0-9a-fA-F-]{36}')
    ->name('admin.deposits.proof');

Route::post('webhooks/payments/{slug}', DepositWebhookController::class)
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:120,1')
    ->name('webhooks.payments');
