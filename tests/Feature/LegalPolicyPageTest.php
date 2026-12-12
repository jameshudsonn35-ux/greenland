<?php

use App\Models\Policy;
use Database\Seeders\PolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists published policies from the current locale in the legal index', function (): void {
    $this->seed(PolicySeeder::class);
    $this->withoutVite();

    Policy::query()->create([
        'slug' => 'draft-policy',
        'title' => 'Draft Policy',
        'effective_date' => '2026-01-01',
        'content' => '# Draft Policy',
        'is_published' => false,
        'locale' => 'en',
    ]);

    Policy::query()->create([
        'slug' => 'translated-policy',
        'title' => 'Translated Policy',
        'effective_date' => '2026-01-01',
        'content' => '# Translated Policy',
        'is_published' => true,
        'show_in_footer' => false,
        'locale' => 'fr',
    ]);

    $this->get(route('legal.index'))
        ->assertOk()
        ->assertSee('Legal and policies')
        ->assertSee('Terms of Service')
        ->assertSee('Privacy Notice')
        ->assertSee('Marketplace, Order and Refund Policy')
        ->assertDontSee('Draft Policy')
        ->assertDontSee('Translated Policy');
});

it('renders a published policy with its version, dates and formatted content', function (): void {
    $this->seed(PolicySeeder::class);
    $this->withoutVite();

    $this->get(route('legal.show', ['slug' => 'terms-of-service']))
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('The rules for using Greenland')
        ->assertSee('Version')
        ->assertSee('Effective')
        ->assertSee('By creating an account, placing an order, offering a service')
        ->assertSee(route('legal.index'))
        ->assertSee(route('legal.show', ['slug' => 'privacy-notice']));
});

it('returns not found for unknown, unpublished and other-locale policies', function (): void {
    $this->seed(PolicySeeder::class);

    Policy::query()->create([
        'slug' => 'draft-policy',
        'title' => 'Draft Policy',
        'effective_date' => '2026-01-01',
        'content' => '# Draft Policy',
        'is_published' => false,
        'locale' => 'en',
    ]);

    Policy::query()->create([
        'slug' => 'translated-policy',
        'title' => 'Translated Policy',
        'effective_date' => '2026-01-01',
        'content' => '# Translated Policy',
        'is_published' => true,
        'locale' => 'fr',
    ]);

    $this->get('/legal/not-a-policy')->assertNotFound();
    $this->get('/legal/draft-policy')->assertNotFound();
    $this->get('/legal/translated-policy')->assertNotFound();
});

it('sanitizes HTML policy content before rendering it', function (): void {
    $this->seed(PolicySeeder::class);
    $this->withoutVite();

    Policy::query()->where('slug', 'cookie-policy')->update([
        'content_format' => 'html',
        'content' => '<h2>Safe policy section</h2><script>alert("xss")</script><a href="javascript:alert(1)" onclick="alert(2)">Unsafe link</a>',
    ]);

    $this->get('/legal/cookie-policy')
        ->assertOk()
        ->assertSee('Safe policy section')
        ->assertSee('Unsafe link')
        ->assertDontSee('<script>')
        ->assertDontSee('javascript:')
        ->assertDontSee('onclick=')
        ->assertDontSee('alert("xss")');
});

it('shows a useful empty state when there are no published policies', function (): void {
    $this->withoutVite();

    $this->get(route('legal.index'))
        ->assertOk()
        ->assertSee('No policies are published yet.')
        ->assertSee('contact support');
});
