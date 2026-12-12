<?php

use App\Models\Setting;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Route;

it('renders the branded public page for an unknown URL', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Greenland QA']);
    $this->withoutVite();

    $this->get('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('We could not find that page.')
        ->assertSee('Greenland QA Support')
        ->assertSee('Back to Greenland QA')
        ->assertSee('Head back to Greenland QA')
        ->assertSee('Visit the help center');
});

it('renders the branded fallback for unlisted server error statuses', function (): void {
    $this->withoutVite();
    Route::get('/test-error-status-507', fn () => abort(507));

    $this->get('/test-error-status-507')
        ->assertStatus(507)
        ->assertSee('507')
        ->assertSee('We are having trouble on our end.')
        ->assertSee('Back to Greenland');
});
