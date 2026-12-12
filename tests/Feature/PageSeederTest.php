<?php

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds feature cards and service chips from config without duplicating them', function (): void {
    $this->seed(PageSeeder::class);

    $section = PageSection::query()->where('key', 'features')->firstOrFail();
    $items = $section->items()->get();
    $featureCount = $items->filter(
        fn (PageSectionItem $item): bool => ($item->data['type'] ?? null) === 'feature',
    )->count();
    $serviceCount = $items->filter(
        fn (PageSectionItem $item): bool => ($item->data['type'] ?? null) === 'service',
    )->count();

    expect($section->title)->toBe(config('greenland.home.features.title'))
        ->and($featureCount)->toBe(count(config('greenland.home.features.features')))
        ->and($serviceCount)->toBe(count(config('greenland.home.features.services')));

    $this->seed(PageSeeder::class);

    expect(PageSection::query()->where('key', 'features')->count())->toBe(1)
        ->and(PageSection::query()->where('key', 'features')->firstOrFail()->items()->count())
        ->toBe($featureCount + $serviceCount);
});

it('seeds what-you-can-do actions from config without duplicating them', function (): void {
    $this->seed(PageSeeder::class);

    $section = PageSection::query()->where('key', 'actions')->firstOrFail();
    $items = $section->items()->get();

    expect($section->title)->toBe(config('greenland.home.actions.title'))
        ->and($items->count())->toBe(count(config('greenland.home.actions.actions')));

    $this->seed(PageSeeder::class);

    expect(PageSection::query()->where('key', 'actions')->count())->toBe(1)
        ->and(PageSection::query()->where('key', 'actions')->firstOrFail()->items()->count())
        ->toBe(count(config('greenland.home.actions.actions')));
});

it('seeds home service cards from config without duplicating them', function (): void {
    $this->seed(PageSeeder::class);

    $section = PageSection::query()->where('key', 'services')->firstOrFail();
    $items = $section->items()->get();

    expect($section->title)->toBe(config('greenland.home.services.title'))
        ->and($items)->toHaveCount(count(config('greenland.home.services.services')))
        ->and($items->first()->data['flow'])->toHaveCount(3);

    $this->seed(PageSeeder::class);

    expect(PageSection::query()->where('key', 'services')->count())->toBe(1)
        ->and(PageSection::query()->where('key', 'services')->firstOrFail()->items()->count())
        ->toBe(count(config('greenland.home.services.services')));
});

it('seeds the how-it-works timeline under the key used by its CMS resolver', function (): void {
    $this->seed(PageSeeder::class);

    $section = PageSection::query()->where('key', 'how-it-works')->firstOrFail();
    $items = $section->items()->get();

    expect($section->title)->toBe(config('greenland.home.how.title'))
        ->and($items)->toHaveCount(6)
        ->and($items->first()->data['art'])->toBe('signup');

    $this->seed(PageSeeder::class);

    expect(PageSection::query()->where('key', 'how-it-works')->count())->toBe(1)
        ->and(PageSection::query()->where('key', 'how-it-works')->firstOrFail()->items()->count())
        ->toBe(6);
});

it('seeds the crypto preview sections and preserves CMS edits when reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $page = Page::query()->where('slug', 'crypto-p2p')->firstOrFail();
    $sections = $page->sections()->get()->keyBy('key');

    expect($page->is_published)->toBeTrue()
        ->and($sections->keys()->sort()->values()->all())->toBe([
            'crypto-ad-builder',
            'crypto-faq-waitlist',
            'crypto-features',
            'crypto-hero',
            'crypto-offers',
            'crypto-trade-room',
        ])
        ->and($sections['crypto-features']->items)
        ->toHaveCount(count(config('greenland.crypto_p2p.features.cards.buyer')) + count(config('greenland.crypto_p2p.features.cards.seller')))
        ->and($sections['crypto-offers']->items)
        ->toHaveCount(count(config('greenland.crypto_p2p.offers.buy_offers')) + count(config('greenland.crypto_p2p.offers.sell_offers')))
        ->and($sections['crypto-faq-waitlist']->items)
        ->toHaveCount(count(config('greenland.crypto_p2p.faq_waitlist.faq')));

    $faq = $sections['crypto-faq-waitlist']->items()->firstOrFail();
    $faq->update(['title' => 'CMS-edited opening question']);

    $this->seed(PageSeeder::class);

    expect(Page::query()->where('slug', 'crypto-p2p')->count())->toBe(1)
        ->and($sections['crypto-faq-waitlist']->items()->count())
        ->toBe(count(config('greenland.crypto_p2p.faq_waitlist.faq')))
        ->and($faq->fresh()->title)->toBe('CMS-edited opening question');
});

it('seeds the business page sections and preserves CMS edits when reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $page = Page::query()->where('slug', 'business')->firstOrFail();
    $sections = $page->sections()->with('items')->get()->keyBy('key');

    expect($page->is_published)->toBeTrue()
        ->and($sections->keys()->sort()->values()->all())->toBe([
            'business-advantages',
            'business-benefits',
            'business-crypto-preview',
            'business-faq',
            'business-hero',
            'business-pricing',
        ])
        ->and($sections['business-benefits']->items)
        ->toHaveCount(count(config('greenland.business_page.benefits.cards')))
        ->and($sections['business-advantages']->items)
        ->toHaveCount(count(config('greenland.business_page.advantages.rows')))
        ->and($sections['business-crypto-preview']->items)
        ->toHaveCount(count(config('greenland.business_page.crypto_preview.offers')) + count(config('greenland.business_page.crypto_preview.steps')))
        ->and($sections['business-pricing']->items)
        ->toHaveCount(count(config('greenland.business_page.pricing.features')) + count(config('greenland.business_page.pricing.plans')))
        ->and($sections['business-faq']->items)
        ->toHaveCount(count(config('greenland.business_page.faq.faqs')));

    $faq = $sections['business-faq']->items()->firstOrFail();
    $faq->update(['title' => 'CMS-edited business question']);

    $this->seed(PageSeeder::class);

    expect(Page::query()->where('slug', 'business')->count())->toBe(1)
        ->and($sections['business-faq']->items()->count())
        ->toBe(count(config('greenland.business_page.faq.faqs')))
        ->and($faq->fresh()->title)->toBe('CMS-edited business question');
});

it('seeds the safety page sections and preserves CMS edits when reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $page = Page::query()->where('slug', 'safety')->firstOrFail();
    $sections = $page->sections()->with('items')->get()->keyBy('key');

    expect($page->is_published)->toBeTrue()
        ->and($sections->keys()->sort()->values()->all())->toBe([
            'safety-faq',
            'safety-guidelines',
            'safety-hero',
            'safety-order-guide',
            'safety-protections',
            'safety-service-rules',
            'safety-support',
        ])
        ->and($sections['safety-hero']->items)
        ->toHaveCount(count(config('greenland.safety_page.hero.checkpoints')))
        ->and($sections['safety-protections']->items)
        ->toHaveCount(count(config('greenland.safety_page.protections.cards')))
        ->and($sections['safety-order-guide']->items)
        ->toHaveCount(count(config('greenland.safety_page.order_guide.steps')))
        ->and($sections['safety-guidelines']->items)
        ->toHaveCount(count(config('greenland.safety_page.guidelines.cards')))
        ->and($sections['safety-service-rules']->items)
        ->toHaveCount(count(config('greenland.safety_page.service_rules.categories')))
        ->and($sections['safety-faq']->items)
        ->toHaveCount(count(config('greenland.safety_page.faq.faqs')));

    $faq = $sections['safety-faq']->items()->firstOrFail();
    $faq->update(['title' => 'CMS-edited safety question']);

    $this->seed(PageSeeder::class);

    expect(Page::query()->where('slug', 'safety')->count())->toBe(1)
        ->and($sections['safety-faq']->items()->count())
        ->toBe(count(config('greenland.safety_page.faq.faqs')))
        ->and($faq->fresh()->title)->toBe('CMS-edited safety question');
});

it('seeds the services catalog extensions and preserves CMS edits when reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $page = Page::query()->where('slug', 'services')->firstOrFail();
    $sections = $page->sections()->with('items')->get()->keyBy('key');
    $homeServices = PageSection::query()->where('key', 'services')->firstOrFail();

    expect($page->is_published)->toBeTrue()
        ->and($sections->keys()->sort()->values()->all())->toBe([
            'services-page-benefits',
            'services-page-cta',
            'services-page-faq',
            'services-page-hero',
            'services-page-home-services',
            'services-page-how',
        ])
        ->and($sections['services-page-hero']->items)
        ->toHaveCount(count(config('greenland.services_page.hero.highlights')))
        ->and($sections['services-page-benefits']->items)
        ->toHaveCount(count(config('greenland.services_page.benefits.cards')))
        ->and($sections['services-page-how']->items)
        ->toHaveCount(count(config('greenland.services_page.how.steps')))
        ->and($sections['services-page-faq']->items)
        ->toHaveCount(count(config('greenland.services_page.faq.faqs')))
        ->and($homeServices->items)
        ->toHaveCount(count(config('greenland.home.services.services')));

    $faq = $sections['services-page-faq']->items()->firstOrFail();
    $faq->update(['title' => 'CMS-edited catalog question']);

    $this->seed(PageSeeder::class);

    expect(Page::query()->where('slug', 'services')->count())->toBe(1)
        ->and($sections['services-page-faq']->items()->count())
        ->toBe(count(config('greenland.services_page.faq.faqs')))
        ->and($faq->fresh()->title)->toBe('CMS-edited catalog question');
});

it('seeds service category pages and preserves their CMS content when reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $categories = array_keys(config('greenland.service_pages'));
    $pages = Page::query()->whereIn('slug', array_map(
        fn (string $category): string => 'service-'.$category,
        $categories,
    ))->get()->keyBy('slug');

    expect($pages)->toHaveCount(count($categories));

    foreach ($categories as $category) {
        $page = $pages['service-'.$category];

        expect($page->template)->toBe('service-category')
            ->and($page->is_published)->toBeTrue()
            ->and($page->sections()->where('key', 'service-category')->exists())->toBeTrue();
    }

    $socialSection = $pages['service-social']->sections()->where('key', 'service-category')->firstOrFail();
    $sectionData = $socialSection->data;
    $sectionData['notice'] = 'CMS-edited service guidance';
    $socialSection->update(['data' => $sectionData]);

    $this->seed(PageSeeder::class);

    expect(Page::query()->whereIn('slug', array_map(
        fn (string $category): string => 'service-'.$category,
        $categories,
    ))->count())->toBe(count($categories))
        ->and($socialSection->fresh()->data['notice'])->toBe('CMS-edited service guidance');
});

it('preserves the administrator-defined section order when defaults are reseeded', function (): void {
    $this->seed(PageSeeder::class);

    $page = Page::query()->where('slug', 'home')->firstOrFail();
    $sectionIds = $page->sections()->pluck('id')->reverse()->values()->all();
    $page->forceFill(['sections_id' => $sectionIds])->saveQuietly();
    $page->sections()->firstOrFail()->update(['sort_order' => 100]);

    $this->seed(PageSeeder::class);

    $reseededPage = $page->fresh();

    expect($reseededPage->sections_id)->toBe($sectionIds)
        ->and($reseededPage->orderedSections()->pluck('id')->all())->toBe($sectionIds);
});
