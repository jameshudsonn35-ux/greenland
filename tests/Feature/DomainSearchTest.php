<?php

use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Models\User;
use Database\Seeders\ProviderCatalogSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

it('renders the public domain search page', function (): void {
    config(['domains.checkout_enabled' => false]);

    $this->get(route('domains.index'))
        ->assertOk()
        ->assertSee('Find the name your business deserves')
        ->assertSee('Search and registrant guidance are available')
        ->assertSee('from-primary-deep via-primary to-primary-hover', false)
        ->assertSee('How it works')
        ->assertSee('function domainSearch', false)
        ->assertSee('Skip to content')
        ->assertDontSee('id="app-sidebar"', false);
});

it('builds a domain plan and returns a safe unknown status', function (): void {
    $this->get(route('domains.plan', ['q' => 'greenland']))
        ->assertOk()
        ->assertJson([
            'sld' => 'greenland',
            'domains' => [
                'greenland.com',
                'greenland.net',
                'greenland.org',
                'greenland.ng',
                'greenland.com.ng',
                'greenland.ai',
                'greenland.io',
            ],
        ]);

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com'],
    ])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'unknown')
        ->assertJsonPath('results.0.message', 'Live availability could not be confirmed right now.')
        ->assertJsonPath('results.0.domain', 'greenland.com');
});

it('returns live availability from each configured registrar adapter', function (string $slug, string $urlPattern, array|string $body): void {
    $this->seed(ProviderCatalogSeeder::class);

    config([
        'domains.provider_slug' => $slug,
        'services_secrets.CLOUDFLARE_ACCOUNT_ID' => 'test-account',
        'services_secrets.CLOUDFLARE_API_TOKEN' => 'test-token',
        'services_secrets.NAMECHEAP_API_USER' => 'test-user',
        'services_secrets.NAMECHEAP_API_KEY' => 'test-key',
        'services_secrets.NAMECHEAP_USERNAME' => 'test-user',
        'services_secrets.NAMECHEAP_CLIENT_IP' => '203.0.113.1',
        'services_secrets.PORKBUN_API_KEY' => 'test-key',
        'services_secrets.PORKBUN_SECRET_API_KEY' => 'test-secret',
        'services_secrets.SPACESHIP_API_KEY' => 'test-key',
        'services_secrets.SPACESHIP_API_SECRET' => 'test-secret',
        'services_secrets.NAMESILO_API_KEY' => 'test-key',
        'services_secrets.DYNADOT_API_KEY' => 'test-key',
        'services_secrets.OPENSRS_USERNAME' => 'test-user',
        'services_secrets.OPENSRS_API_KEY' => 'test-key',
        'services_secrets.RESELLERCLUB_AUTH_USERID' => '12345',
        'services_secrets.RESELLERCLUB_API_KEY' => 'test-key',
        'services_secrets.GODADDY_API_TOKEN' => 'test-token',
    ]);

    Http::preventStrayRequests();
    Http::fake([$urlPattern => Http::response($body)]);

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com'],
    ])
        ->assertOk()
        ->assertJsonPath('results.0.domain', 'greenland.com')
        ->assertJsonPath('results.0.status', 'available');
})->with([
    'Cloudflare Registrar' => [
        'cloudflare_registrar',
        'api.cloudflare.com/*',
        ['success' => true, 'result' => ['domains' => [['name' => 'greenland.com', 'registrable' => true]]]],
    ],
    'Namecheap' => [
        'namecheap',
        'api.namecheap.com/*',
        '<?xml version="1.0"?><ApiResponse Status="OK"><CommandResponse><DomainCheckResult Domain="greenland.com" Available="true" /></CommandResponse></ApiResponse>',
    ],
    'Porkbun' => [
        'porkbun',
        'api.porkbun.com/*',
        ['status' => 'SUCCESS', 'response' => ['avail' => true, 'price' => '10.99']],
    ],
    'Spaceship' => [
        'spaceship',
        'spaceship.dev/*',
        ['domains' => [['domain' => 'greenland.com', 'result' => 'available', 'premiumPricing' => []]]],
    ],
    'NameSilo' => [
        'name_silo',
        'www.namesilo.com/*',
        ['reply' => ['code' => 300, 'available' => ['domain' => [['$t' => 'greenland.com', 'price' => '10.99']]]]],
    ],
    'Dynadot' => [
        'dynadot',
        'api.dynadot.com/*',
        ['SearchResponse' => ['ResponseCode' => '0', 'SearchResults' => [['DomainName' => 'greenland.com', 'Available' => 'yes']]]],
    ],
    'OpenSRS' => [
        'opensrs',
        '*rr-n1-tor.opensrs.net:55443*',
        '<OPS_envelope><body><data_block><dt_assoc><item key="response_code">210</item></dt_assoc></data_block></body></OPS_envelope>',
    ],
    'ResellerClub' => [
        'resellerclub',
        '*httpapi.com/*',
        ['greenland.com' => ['status' => 'available']],
    ],
    'GoDaddy' => [
        'godaddy',
        'api.godaddy.com/*',
        [['domain' => 'greenland.com', 'available' => true]],
    ],
]);

it('returns unknown while the selected registrar credentials are missing', function (): void {
    $this->seed(ProviderCatalogSeeder::class);
    config(['domains.provider_slug' => null]);

    Http::preventStrayRequests();

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com'],
    ])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'unknown');
});

it('returns unknown when the registrar API rejects an availability request', function (): void {
    $this->seed(ProviderCatalogSeeder::class);

    config([
        'domains.provider_slug' => 'namecheap',
        'services_secrets.NAMECHEAP_API_USER' => 'test-user',
        'services_secrets.NAMECHEAP_API_KEY' => 'test-key',
        'services_secrets.NAMECHEAP_USERNAME' => 'test-user',
        'services_secrets.NAMECHEAP_CLIENT_IP' => '203.0.113.1',
    ]);

    Http::preventStrayRequests();
    Http::fake(['api.namecheap.com/*' => Http::response([], 503)]);

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com'],
    ])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'unknown');
});

it('maps Namecheap taken responses without treating them as availability', function (): void {
    $this->seed(ProviderCatalogSeeder::class);

    config([
        'services_secrets.NAMECHEAP_API_USER' => 'test-user',
        'services_secrets.NAMECHEAP_API_KEY' => 'test-key',
        'services_secrets.NAMECHEAP_USERNAME' => 'test-user',
        'services_secrets.NAMECHEAP_CLIENT_IP' => '203.0.113.1',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'api.namecheap.com/*' => Http::response(
            '<?xml version="1.0"?><ApiResponse Status="OK"><CommandResponse>'
            .'<DomainCheckResult Domain="greenland.com" Available="true" />'
            .'<DomainCheckResult Domain="taken.com" Available="false" />'
            .'</CommandResponse></ApiResponse>'
        ),
    ]);

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com', 'taken.com'],
    ])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'available')
        ->assertJsonPath('results.1.status', 'taken');
});

it('switches the audited domain default when the selected provider is configured', function (): void {
    $this->seed(ProviderCatalogSeeder::class);

    config([
        'services_secrets.PORKBUN_API_KEY' => 'test-key',
        'services_secrets.PORKBUN_SECRET_API_KEY' => 'test-secret',
        'domains.provider_slug' => null,
    ]);

    $exitCode = Artisan::call('domains:set-default-provider', [
        'provider' => 'porkbun',
        '--reason' => 'Switching due to provider outage',
    ]);

    expect($exitCode)->toBe(0)
        ->and(ProviderCapability::query()
            ->whereHas('provider', fn ($query) => $query->where('slug', 'porkbun'))
            ->where('capability', 'domain_registration')
            ->where('is_default', true)
            ->exists())->toBeTrue();

    $this->assertDatabaseHas('provider_default_changes', [
        'capability' => 'domain_registration',
        'reason' => 'Switching due to provider outage',
    ]);
});

it('limits repeated domain searches from the same client', function (): void {
    foreach (range(1, 20) as $attempt) {
        $this->get(route('domains.plan', ['q' => 'greenland']))
            ->assertOk();
    }

    $this->get(route('domains.plan', ['q' => 'greenland']))
        ->assertStatus(429);
});

it('limits live availability checks to five requests per minute', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('domains.check'), [
            'domains' => ['greenland.com'],
        ])->assertOk();
    }

    $this->postJson(route('domains.check'), [
        'domains' => ['greenland.com'],
    ])->assertStatus(429);
});

it('redirects unauthenticated users before domain checkout', function (): void {
    $this->get(route('domains.checkout', ['quote' => 'greenland.com']))
        ->assertRedirect(route('login'));
});

it('renders the authenticated domain shell while checkout is disabled', function (): void {
    config(['domains.checkout_enabled' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('domains.app.index'))
        ->assertOk()
        ->assertSee('Find the name your business deserves')
        ->assertSee('Search and registrant guidance are available')
        ->assertSee('id="app-sidebar"', false);
});

it('activates the registrar adapters and seeds Namecheap as the default', function (): void {
    $this->seed(ProviderCatalogSeeder::class);
    $this->seed(ProviderCatalogSeeder::class);

    $slugs = [
        'cloudflare_registrar',
        'namecheap',
        'porkbun',
        'spaceship',
        'name_silo',
        'dynadot',
        'opensrs',
        'resellerclub',
        'godaddy',
    ];

    $providers = Provider::query()
        ->whereIn('slug', $slugs)
        ->get();

    expect($providers)->toHaveCount(9)
        ->and($providers->every(fn (Provider $provider): bool => $provider->is_enabled))->toBeTrue();

    expect(ProviderCapability::query()
        ->whereIn('provider_id', $providers->modelKeys())
        ->where('capability', 'domain_registration')
        ->where('is_enabled', true)
        ->count())->toBe(9)
        ->and(ProviderCapability::query()
            ->whereIn('provider_id', $providers->modelKeys())
            ->where('capability', 'domain_registration')
            ->where('is_default', true)
            ->whereHas('provider', fn ($query) => $query->where('slug', 'namecheap'))
            ->count())->toBe(1);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
