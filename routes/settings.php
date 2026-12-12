<?php

use App\Livewire\Identity\Verification as IdentityVerification;
use Illuminate\Support\Facades\Route;

// Account settings available to every signed-in user
Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
    Route::get('settings/identity/{scope?}', IdentityVerification::class)
        ->where('scope', 'personal|business')
        ->name('settings.identity');
});

// Settings that require a verified email when the platform setting is enabled
Route::middleware(['auth', 'email.verified.when.required'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

// Public passkey endpoint metadata
Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
