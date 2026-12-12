<?php

use App\Models\User;
use App\Services\Boost\BoostCatalogSync;
use App\Services\Boost\BoostOrderException;
use App\Services\Boost\BoostPublisher;
use App\Services\Boost\BoostQuoter;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\ProviderCatalogSeeder;
use Database\Seeders\SocialMediaPlatformSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

final class BoostCatalogPanel
{
    /** @var list<array<string, mixed>> */
    public static array $services = [];
}

function boostCatalogMapping(string $code): ?object
{
    return DB::table('provider_service_mappings')->where('provider_product_code', $code)->first();
}

function boostCatalogPublish(): array
{
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => now()]);
    app(BoostCatalogSync::class)->run('justanotherpanel');
    $id = (int) boostCatalogMapping('7')->id;
    $result = app(BoostPublisher::class)->publish($id, 'instagram', 'followers', 'Instagram followers', '25');

    return ['mapping' => $id, 'service' => $result['service_id'], 'price' => $result['price']];
}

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

    BoostCatalogPanel::$services = [
        ['service' => 7, 'name' => 'Instagram Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => 100, 'max' => 10000, 'refill' => true, 'cancel' => true],
        ['service' => 8, 'name' => 'TikTok Views', 'type' => 'Default', 'category' => 'TikTok', 'rate' => '0.10', 'min' => 100, 'max' => 100000, 'refill' => false, 'cancel' => false],
        ['service' => 9, 'name' => 'Instagram Custom Comments', 'type' => 'Custom Comments', 'category' => 'Instagram', 'rate' => '5.00', 'min' => 10, 'max' => 1000, 'refill' => false, 'cancel' => false],
    ];

    Http::fake(['panel.test/*' => fn ($request) => Http::response($request['action'] === 'services' ? BoostCatalogPanel::$services : ['balance' => '10', 'currency' => 'USD'])]);
});

it('imports plain services as inactive drafts and skips the rest', function () {
    $stats = app(BoostCatalogSync::class)->run('justanotherpanel');
    $m = boostCatalogMapping('7');

    expect($stats['created'])->toBe(2)->and($stats['skipped'])->toBe(1)
        ->and((bool) $m->is_active)->toBeFalse()->and($m->policy_status)->toBe('pending_review')->and($m->test_status)->toBe('untested')
        ->and($m->product_id)->toBeNull()->and($m->boost_service_id)->toBeNull()->and($m->platform)->toBe('instagram')->and($m->service_type)->toBe('followers')
        ->and(boostCatalogMapping('9'))->toBeNull();
});

it('changes nothing on a second run and updates only the draft when the cost changes', function () {
    app(BoostCatalogSync::class)->run('justanotherpanel');

    expect(app(BoostCatalogSync::class)->run('justanotherpanel')['unchanged'])->toBe(2);

    BoostCatalogPanel::$services[0]['rate'] = '1.20';
    $stats = app(BoostCatalogSync::class)->run('justanotherpanel');

    expect($stats['updated'])->toBe(1)
        ->and((float) boostCatalogMapping('7')->provider_cost)->toBe(1.2)
        ->and((bool) boostCatalogMapping('7')->is_active)->toBeFalse();
});

it('deactivates a mapping the provider stops listing', function () {
    app(BoostCatalogSync::class)->run('justanotherpanel');
    DB::table('provider_service_mappings')->where('provider_product_code', '8')->update(['is_active' => true]);
    BoostCatalogPanel::$services = array_slice(BoostCatalogPanel::$services, 0, 1);

    $stats = app(BoostCatalogSync::class)->run('justanotherpanel');

    expect($stats['deactivated'])->toBe(1)->and((bool) boostCatalogMapping('8')->is_active)->toBeFalse();
});

it('refuses to change anything when nothing usable comes back', function () {
    BoostCatalogPanel::$services = [];

    expect(fn () => app(BoostCatalogSync::class)->run('justanotherpanel'))->toThrow(RuntimeException::class);
    expect(DB::table('provider_service_mappings')->count())->toBe(0);
});

it('publishes a draft Boost service that customers cannot buy yet', function () {
    $r = boostCatalogPublish();
    $service = DB::table('boost_services')->where('id', $r['service'])->first();
    $mapping = boostCatalogMapping('7');

    expect($service->status)->toBe('draft')
        ->and(abs((float) $service->unit_price - 0.001125) < 1e-9)->toBeTrue()
        ->and($service->service_type)->toBe('followers')
        ->and((int) $mapping->boost_service_id)->toBe($r['service'])->and($mapping->product_id)->toBeNull()
        ->and($mapping->policy_status)->toBe('approved')->and($mapping->test_status)->toBe('untested');

    expect(fn () => app(BoostQuoter::class)->quote($r['service'], 100))->toThrow(BoostOrderException::class);
    expect(fn () => app(BoostPublisher::class)->publish($r['mapping'], 'instagram', 'followers', 'Again', '25'))->toThrow(InvalidArgumentException::class);
});

it('goes live only after a recorded test, and never below cost', function () {
    $r = boostCatalogPublish();
    $publisher = app(BoostPublisher::class);

    expect(fn () => $publisher->goLive($r['mapping'], 'Approved after pilot test.'))->toThrow(InvalidArgumentException::class);

    $publisher->markTested($r['mapping'], true, 'Small real order delivered.');
    DB::table('boost_services')->where('id', $r['service'])->update(['unit_price' => '0.0005']);

    expect(fn () => $publisher->goLive($r['mapping'], 'Approved after pilot test.'))->toThrow(InvalidArgumentException::class);

    DB::table('boost_services')->where('id', $r['service'])->update(['unit_price' => $r['price']]);
    $publisher->goLive($r['mapping'], 'Approved after pilot test.');
    $quote = app(BoostQuoter::class)->quote($r['service'], 1000);

    expect(DB::table('boost_services')->where('id', $r['service'])->value('status'))->toBe('active')
        ->and($quote->total)->toBe('1.13')->and($quote->platformCode)->toBe('instagram');

    $publisher->pause($r['mapping'], 'Provider is having delivery issues.');

    expect(DB::table('boost_services')->where('id', $r['service'])->value('status'))->toBe('paused');
});

it('bounds a quote by the Boost service and provider limits', function () {
    $r = boostCatalogPublish();
    app(BoostPublisher::class)->markTested($r['mapping'], true, 'Small real order delivered.');
    app(BoostPublisher::class)->goLive($r['mapping'], 'Approved after pilot test.');

    expect(fn () => app(BoostQuoter::class)->quote($r['service'], 50))->toThrow(BoostOrderException::class)
        ->and(fn () => app(BoostQuoter::class)->quote($r['service'], 20000))->toThrow(BoostOrderException::class);
});

it('hides live services when their provider is no longer approved for sales', function () {
    $r = boostCatalogPublish();
    $publisher = app(BoostPublisher::class);
    $publisher->markTested($r['mapping'], true, 'Small real order delivered.');
    $publisher->goLive($r['mapping'], 'Approved after pilot test.');
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => null]);

    $this->actingAs(User::factory()->create())
        ->get(route('boost.new'))
        ->assertOk()
        ->assertDontSee('Instagram followers');

    expect(fn () => app(BoostQuoter::class)->quote($r['service'], 1000))
        ->toThrow(BoostOrderException::class);
});
