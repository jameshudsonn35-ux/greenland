<?php

use App\Models\Faq;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders published FAQs and their topic navigation', function (): void {
    $this->seed(FaqSeeder::class);
    $this->withoutVite();

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee('How can we help?')
        ->assertSee('What is this marketplace?')
        ->assertSee('16 answers')
        ->assertSee('Getting started')
        ->assertSee('Browse by topic')
        ->assertSee(route('login'));
});

it('links authenticated help center visitors to in-app support', function (): void {
    $this->seed([FaqSeeder::class, SettingSeeder::class]);
    $this->withoutVite();
    $this->actingAs(User::factory()->create());

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee(route('support.index'), false);
});

it('filters answers by search term and category', function (): void {
    $this->seed(FaqSeeder::class);
    $this->withoutVite();

    $this->get(route('help.index', [
        'q' => 'escrow',
        'category' => 'Payments and wallet',
    ]))
        ->assertOk()
        ->assertSee('Does the platform hold payments in escrow?')
        ->assertDontSee('What is this marketplace?');
});

it('excludes unpublished FAQs and FAQs for other locales', function (): void {
    $this->seed(FaqSeeder::class);
    $this->withoutVite();

    Faq::query()->create([
        'category' => 'Hidden',
        'question' => 'Unpublished answer must stay hidden',
        'answer' => 'Draft content.',
        'locale' => 'en',
        'is_published' => false,
    ]);

    Faq::query()->create([
        'category' => 'Translated',
        'question' => 'French answer must stay hidden',
        'answer' => 'Translated content.',
        'locale' => 'fr',
        'is_published' => true,
    ]);

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee('What is this marketplace?')
        ->assertDontSee('Unpublished answer must stay hidden')
        ->assertDontSee('French answer must stay hidden');
});

it('shows configured public support channels', function (): void {
    $this->seed(FaqSeeder::class);
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    Setting::query()->where('key', 'site.support_email')->update(['value' => 'help@example.test']);
    Setting::query()->where('key', 'site.support_phone')->update(['value' => '+1 (202) 555-0144']);
    Setting::query()->where('key', 'support.business_hours')->update(['value' => 'Monday-Friday, 9:00-17:00 UTC']);
    Setting::flush();

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee('mailto:help@example.test', false)
        ->assertSee('help@example.test')
        ->assertSee('tel:+12025550144', false)
        ->assertSee('+1 (202) 555-0144')
        ->assertSee('Monday-Friday, 9:00-17:00 UTC');
});

it('omits invalid public support contact values', function (): void {
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    Setting::query()->where('key', 'site.support_email')->update(['value' => 'javascript:alert(1)']);
    Setting::query()->where('key', 'site.support_phone')->update(['value' => 'javascript:alert(2)']);
    Setting::flush();

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee('No public email or phone is configured yet.')
        ->assertDontSee('javascript:', false)
        ->assertDontSee('mailto:')
        ->assertDontSee('tel:');
});

it('hides support contact details when the support center is disabled', function (): void {
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    Setting::query()->where('key', 'support.enabled')->update(['value' => '0']);
    Setting::query()->where('key', 'site.support_email')->update(['value' => 'help@example.test']);
    Setting::flush();

    $this->get(route('help.index'))
        ->assertOk()
        ->assertSee('Account support is currently unavailable.')
        ->assertDontSee('mailto:help@example.test', false)
        ->assertDontSee('help@example.test');
});

it('validates help search query length', function (): void {
    $this->withoutVite();

    $this->get(route('help.index', ['q' => str_repeat('x', 101)]))
        ->assertSessionHasErrors('q');
});
