<?php

use Database\Seeders\CurrencySeeder;
use Database\Seeders\ProviderCatalogSeeder;
use Database\Seeders\SocialMediaPlatformSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(CurrencySeeder::class);

    if (! DB::table('currencies')->where('code', 'USD')->exists()) {
        $this->markTestSkipped('USD is not in your CurrencySeeder.');
    }

    $this->seed(SocialMediaPlatformSeeder::class);
    $this->seed(ProviderCatalogSeeder::class);
    config()->set('services_secrets.BOOST_JAP_API_URL', 'https://panel.test/api/v2');
    config()->set('services_secrets.BOOST_JAP_API_KEY', 'KEY');
    config()->set('boost.providers.justanotherpanel', ['currency' => 'USD']);

    Http::fake(['panel.test/*' => fn ($request) => Http::response($request['action'] === 'services'
        ? [['service' => 7, 'name' => 'Instagram Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => 100, 'max' => 10000, 'refill' => true, 'cancel' => true]]
        : ['balance' => '10', 'currency' => 'USD'])]);
});

it('syncs the catalogue and lists the drafts', function () {
    $this->artisan('boost:sync-catalog')->assertSuccessful();
    $this->artisan('boost:mappings', ['--draft' => true])->expectsOutputToContain('Instagram Followers')->assertSuccessful();

    expect(DB::table('provider_service_mappings')->count())->toBe(1);
});

it('does not write anything on a dry run', function () {
    $this->artisan('boost:sync-catalog', ['--dry-run' => true])->assertSuccessful();

    expect(DB::table('provider_service_mappings')->count())->toBe(0);
});

it('publishes, tests and goes live from the command line', function () {
    $this->artisan('boost:sync-catalog')->assertSuccessful();
    $id = (int) DB::table('provider_service_mappings')->value('id');

    $this->artisan('boost:go-live', ['mapping' => $id, '--note' => 'Too early to approve this.'])->assertFailed();
    $this->artisan('boost:publish', ['mapping' => $id, '--title' => 'Instagram followers', '--margin' => '25'])->assertSuccessful();
    $this->artisan('boost:test', ['mapping' => $id, 'result' => 'pass', '--note' => 'Small real order delivered.'])->assertSuccessful();
    $this->artisan('boost:go-live', ['mapping' => $id, '--note' => 'Approved after the pilot test.'])->assertFailed();
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => now()]);
    $this->artisan('boost:go-live', ['mapping' => $id, '--note' => 'Approved after the pilot test.'])->assertSuccessful();

    expect(DB::table('boost_services')->value('status'))->toBe('active');
});

it('switches the default provider only to one that is ready', function () {
    $this->artisan('boost:set-default', ['provider' => 'smmkings', '--note' => 'Switching for testing.'])->assertFailed();
    $this->artisan('boost:set-default', ['provider' => 'justanotherpanel'])->assertFailed(); // note missing

    $this->artisan('boost:set-default', ['provider' => 'justanotherpanel', '--note' => 'Switching for testing.'])->assertFailed();
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => now()]);
    $this->artisan('boost:set-default', ['provider' => 'justanotherpanel', '--note' => 'Switching for testing.'])->assertSuccessful();

    $default = DB::table('provider_capabilities as c')->join('providers as p', 'p.id', '=', 'c.provider_id')
        ->where('c.capability', 'social_engagement')->where('c.is_default', true)->pluck('p.slug')->all();

    expect($default)->toBe(['justanotherpanel']);
});

it('records written resale approval with an audit note', function () {
    $this->artisan('boost:approve-provider', ['provider' => 'justanotherpanel'])->assertFailed();
    expect(DB::table('providers')->where('slug', 'justanotherpanel')->value('commercial_approved_at'))->toBeNull();

    $this->artisan('boost:approve-provider', [
        'provider' => 'justanotherpanel',
        '--note' => 'Resale agreement and platform policy reviewed.',
    ])->assertSuccessful();

    expect(DB::table('providers')->where('slug', 'justanotherpanel')->value('commercial_approved_at'))->not->toBeNull();
    expect(DB::table('activity_log')->where('log_name', 'boost')->where('description', 'provider.commercial_approval_recorded')->count())->toBe(1);
});
