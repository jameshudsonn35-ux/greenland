<?php

use App\Livewire\Boost\BoostNew;
use App\Models\User;
use App\Services\Boost\BoostCatalogSync;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\ProviderCatalogSeeder;
use Database\Seeders\SocialMediaPlatformSeeder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

final class BoostPreviewPanel
{
    /** @return list<array<string, int|string|bool>> */
    public static function services(): array
    {
        return [
            ['service' => 7, 'name' => 'Instagram Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => 100, 'max' => 10000, 'refill' => true, 'cancel' => true],
            ['service' => 8, 'name' => 'TikTok Views', 'type' => 'Default', 'category' => 'TikTok', 'rate' => '0.10', 'min' => 100, 'max' => 100000, 'refill' => false, 'cancel' => false],
        ];
    }
}

beforeEach(function (): void {
    config()->set('services_secrets.BOOST_JAP_API_URL', 'https://panel.test/api/v2');
    config()->set('services_secrets.BOOST_JAP_API_KEY', 'TEST_KEY');
    config()->set('boost.providers.justanotherpanel', ['currency' => 'USD']);

    Http::fake([
        'panel.test/*' => fn ($request) => Http::response(
            $request['action'] === 'services' ? BoostPreviewPanel::services() : ['balance' => '10', 'currency' => 'USD']
        ),
    ]);
});

it('shows imported services in a local read-only preview', function (): void {
    $this->seed([
        CurrencySeeder::class,
        SocialMediaPlatformSeeder::class,
        ProviderCatalogSeeder::class,
    ]);

    app(BoostCatalogSync::class)->run('justanotherpanel');
    $this->app->detectEnvironment(fn (): string => 'local');
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(BoostNew::class)
        ->assertDontSee('Imported services')
        ->assertSee('Ordering is not open yet');

    $this->actingAs($user)
        ->get(route('boost.new', ['boost_preview' => 1]))
        ->assertOk()
        ->assertSee('Imported services');

    Livewire::actingAs($user)
        ->test(BoostNew::class)
        ->set('catalogPreview', true)
        ->assertSee('Local provider catalogue preview')
        ->assertSee('How social media boosting works')
        ->assertSee('Select a platform, engagement type and available service.')
        ->assertSee('Instagram Followers')
        ->assertSee('TikTok Views')
        ->assertDontSee('Place order')
        ->set('previewSearch', 'Instagram')
        ->assertSee('Instagram Followers')
        ->assertDontSee('TikTok Views')
        ->call('place')
        ->assertSet('error', 'This local catalogue preview is read-only. Orders are disabled.');

    $this->assertDatabaseCount('orders', 0);
});

it('renders the marketplace pagination label as a string', function (): void {
    $paginator = new LengthAwarePaginator(range(1, 24), 25, 24);

    $html = Blade::render('<x-marketplace.pagination :paginator="$paginator" />', [
        'paginator' => $paginator,
    ]);

    expect($html)->toContain('aria-label="Page navigation"');
});

it('does not expose draft services outside the local environment', function (): void {
    $this->seed([
        CurrencySeeder::class,
        SocialMediaPlatformSeeder::class,
        ProviderCatalogSeeder::class,
    ]);

    app(BoostCatalogSync::class)->run('justanotherpanel');
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->actingAs(User::factory()->create())
        ->get(route('boost.new', ['boost_preview' => 1]))
        ->assertOk()
        ->assertDontSee('Local provider catalogue preview')
        ->assertDontSee('Instagram Followers')
        ->assertSee('Ordering is not open yet');
});
