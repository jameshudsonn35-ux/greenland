<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $hero = (array) config('greenland.home.hero', []);
        $features = (array) config('greenland.home.features', []);
        $services = (array) config('greenland.home.services', []);
        $actions = (array) config('greenland.home.actions', []);
        $how = (array) config('greenland.home.how');
        $cryptoP2p = (array) config('greenland.crypto_p2p', []);
        $businessPageContent = (array) config('greenland.business_page', []);
        $safetyPageContent = (array) config('greenland.safety_page', []);
        $servicesPageContent = (array) config('greenland.services_page', []);
        $serviceCategoryPagesContent = (array) config('greenland.service_pages', []);

        DB::transaction(function () use ($hero, $features, $services, $actions, $how, $cryptoP2p, $businessPageContent, $safetyPageContent, $servicesPageContent, $serviceCategoryPagesContent): void {
            $page = Page::firstOrCreate(
                ['slug' => 'home'],
                [
                    'title' => 'Home',
                    'type' => 'dynamic',
                    'template' => 'home',
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->seedHero($page, $hero);
            $this->seedFeatures($page, $features);
            $this->seedServices($page, $services);
            $this->seedActions($page, $actions);
            $this->seedHow($page, $how);
            $this->syncPageSectionIds($page, ['hero', 'features', 'services', 'actions', 'how-it-works']);

            $businessPage = Page::firstOrCreate(
                ['slug' => 'business'],
                [
                    'title' => 'Greenland for business',
                    'type' => 'dynamic',
                    'template' => 'business',
                    'meta_title' => data_get($businessPageContent, 'meta.title'),
                    'meta_description' => data_get($businessPageContent, 'meta.description'),
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->markLegacyPageDynamic($businessPage, 'business');
            $this->seedBusinessPage($businessPage, $businessPageContent);
            $this->syncPageSectionIds($businessPage, [
                'business-hero',
                'business-benefits',
                'business-advantages',
                'business-crypto-preview',
                'business-pricing',
                'business-faq',
            ]);

            $cryptoPage = Page::firstOrCreate(
                ['slug' => 'crypto-p2p'],
                [
                    'title' => 'Crypto P2P',
                    'type' => 'dynamic',
                    'template' => 'crypto-p2p',
                    'meta_title' => data_get($cryptoP2p, 'meta.title'),
                    'meta_description' => data_get($cryptoP2p, 'meta.description'),
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->markLegacyPageDynamic($cryptoPage, 'crypto-p2p');
            $this->seedCryptoP2p($cryptoPage, $cryptoP2p);
            $this->syncPageSectionIds($cryptoPage, [
                'crypto-hero',
                'crypto-features',
                'crypto-offers',
                'crypto-trade-room',
                'crypto-ad-builder',
                'crypto-faq-waitlist',
            ]);

            $safetyPage = Page::firstOrCreate(
                ['slug' => 'safety'],
                [
                    'title' => 'Safety and rules',
                    'type' => 'dynamic',
                    'template' => 'safety',
                    'meta_title' => data_get($safetyPageContent, 'meta.title'),
                    'meta_description' => data_get($safetyPageContent, 'meta.description'),
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->markLegacyPageDynamic($safetyPage, 'safety');
            $this->seedSafetyPage($safetyPage, $safetyPageContent);
            $this->syncPageSectionIds($safetyPage, [
                'safety-hero',
                'safety-protections',
                'safety-order-guide',
                'safety-guidelines',
                'safety-service-rules',
                'safety-faq',
                'safety-support',
            ]);

            $servicesPage = Page::firstOrCreate(
                ['slug' => 'services'],
                [
                    'title' => 'Explore services',
                    'type' => 'dynamic',
                    'template' => 'services',
                    'meta_title' => data_get($servicesPageContent, 'meta.title'),
                    'meta_description' => data_get($servicesPageContent, 'meta.description'),
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->markLegacyPageDynamic($servicesPage, 'services');
            $this->seedServicesPage($servicesPage, $servicesPageContent);
            $this->syncPageSectionIds($servicesPage, [
                'services-page-hero',
                'services-page-home-services',
                'services-page-benefits',
                'services-page-how',
                'services-page-faq',
                'services-page-cta',
            ]);
            $this->seedServiceCategoryPages($serviceCategoryPagesContent);
        });
    }

    /**
     * @param  array<string,mixed>  $content
     */
    private function seedBusinessPage(Page $page, array $content): void
    {
        $hero = (array) ($content['hero'] ?? []);
        $this->seedPageSection($page, 'business-hero', $hero, [], ['title', 'description'], 0);

        $benefits = (array) ($content['benefits'] ?? []);
        $this->seedPageSection(
            $page,
            'business-benefits',
            $benefits,
            array_values(array_filter((array) ($benefits['cards'] ?? []), 'is_array')),
            ['title', 'description', 'cards'],
            10,
        );

        $advantages = (array) ($content['advantages'] ?? []);
        $this->seedPageSection(
            $page,
            'business-advantages',
            $advantages,
            array_values(array_filter((array) ($advantages['rows'] ?? []), 'is_array')),
            ['title', 'description', 'rows'],
            20,
        );

        $cryptoPreview = (array) ($content['crypto_preview'] ?? []);
        $cryptoItems = array_merge(
            array_values(array_filter((array) ($cryptoPreview['offers'] ?? []), 'is_array')),
            array_values(array_filter((array) ($cryptoPreview['steps'] ?? []), 'is_array')),
        );
        $this->seedPageSection(
            $page,
            'business-crypto-preview',
            $cryptoPreview,
            $cryptoItems,
            ['title', 'description', 'stats', 'offers', 'steps'],
            30,
        );

        $pricing = (array) ($content['pricing'] ?? []);
        $pricingItems = array_merge(
            array_values(array_filter((array) ($pricing['features'] ?? []), 'is_array')),
            array_values(array_filter((array) ($pricing['plans'] ?? []), 'is_array')),
        );
        $this->seedPageSection(
            $page,
            'business-pricing',
            $pricing,
            $pricingItems,
            ['title', 'description', 'features', 'plans'],
            40,
        );

        $faq = (array) ($content['faq'] ?? []);
        $this->seedPageSection(
            $page,
            'business-faq',
            $faq,
            array_values(array_filter((array) ($faq['faqs'] ?? []), 'is_array')),
            ['title', 'description', 'faqs'],
            50,
        );
    }

    /**
     * @param  array<string,mixed>  $content
     */
    private function seedSafetyPage(Page $page, array $content): void
    {
        $hero = (array) ($content['hero'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-hero',
            $hero,
            array_values(array_filter((array) ($hero['checkpoints'] ?? []), 'is_array')),
            ['title', 'description', 'checkpoints'],
            0,
        );

        $protections = (array) ($content['protections'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-protections',
            $protections,
            array_values(array_filter((array) ($protections['cards'] ?? []), 'is_array')),
            ['title', 'description', 'cards'],
            10,
        );

        $orderGuide = (array) ($content['order_guide'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-order-guide',
            $orderGuide,
            array_values(array_filter((array) ($orderGuide['steps'] ?? []), 'is_array')),
            ['title', 'description', 'steps'],
            20,
        );

        $guidelines = (array) ($content['guidelines'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-guidelines',
            $guidelines,
            array_values(array_filter((array) ($guidelines['cards'] ?? []), 'is_array')),
            ['title', 'description', 'cards'],
            30,
        );

        $serviceRules = (array) ($content['service_rules'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-service-rules',
            $serviceRules,
            array_values(array_filter((array) ($serviceRules['categories'] ?? []), 'is_array')),
            ['title', 'description', 'categories'],
            40,
        );

        $faq = (array) ($content['faq'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-faq',
            $faq,
            array_values(array_filter((array) ($faq['faqs'] ?? []), 'is_array')),
            ['title', 'description', 'faqs'],
            50,
        );

        $support = (array) ($content['support'] ?? []);
        $this->seedPageSection(
            $page,
            'safety-support',
            $support,
            [],
            ['title', 'description'],
            60,
        );
    }

    /**
     * @param  array<string,mixed>  $content
     */
    private function seedServicesPage(Page $page, array $content): void
    {
        $hero = (array) ($content['hero'] ?? []);
        $this->seedPageSection(
            $page,
            'services-page-hero',
            $hero,
            array_values(array_filter((array) ($hero['highlights'] ?? []), 'is_array')),
            ['title', 'description', 'highlights'],
            0,
        );

        $catalogServices = (array) config('greenland.home.services', []);
        $this->seedPageSection(
            $page,
            'services-page-home-services',
            $catalogServices,
            [],
            ['title', 'description', 'services'],
            10,
        );

        $benefits = (array) ($content['benefits'] ?? []);
        $this->seedPageSection(
            $page,
            'services-page-benefits',
            $benefits,
            array_values(array_filter((array) ($benefits['cards'] ?? []), 'is_array')),
            ['title', 'description', 'cards'],
            20,
        );

        $how = (array) ($content['how'] ?? []);
        $this->seedPageSection(
            $page,
            'services-page-how',
            $how,
            array_values(array_filter((array) ($how['steps'] ?? []), 'is_array')),
            ['title', 'description', 'steps'],
            30,
        );

        $faq = (array) ($content['faq'] ?? []);
        $this->seedPageSection(
            $page,
            'services-page-faq',
            $faq,
            array_values(array_filter((array) ($faq['faqs'] ?? []), 'is_array')),
            ['title', 'description', 'faqs'],
            40,
        );

        $cta = (array) ($content['cta'] ?? []);
        $this->seedPageSection(
            $page,
            'services-page-cta',
            $cta,
            [],
            ['title', 'description'],
            50,
        );
    }

    /**
     * @param  array<string,array<string,mixed>>  $servicePages
     */
    private function seedServiceCategoryPages(array $servicePages): void
    {
        foreach ($servicePages as $category => $content) {
            if (! is_string($category) || ! preg_match('/^[a-z]+(?:-[a-z]+)*$/', $category) || ! is_array($content)) {
                continue;
            }

            $page = Page::firstOrCreate(
                ['slug' => 'service-'.$category],
                [
                    'title' => $content['title'] ?? ucfirst($category),
                    'type' => 'dynamic',
                    'template' => 'service-category',
                    'meta_title' => data_get($content, 'meta.title'),
                    'meta_description' => data_get($content, 'meta.description'),
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );

            $this->markLegacyPageDynamic($page, 'service-category');

            PageSection::firstOrCreate(
                ['page_id' => $page->id, 'key' => 'service-category'],
                [
                    'title' => $content['title'] ?? null,
                    'subtitle' => $content['description'] ?? null,
                    'data' => array_diff_key($content, array_flip(['home_service', 'meta', 'title', 'description'])),
                    'layout' => 'default',
                    'background' => null,
                    'is_active' => true,
                    'sort_order' => 0,
                ],
            );

            $this->syncPageSectionIds($page, ['service-category']);
        }
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function syncPageSectionIds(Page $page, array $keys): void
    {
        if ($page->sections_id !== null && $page->sections_id !== []) {
            return;
        }

        $sections = $page->sections()->get()->keyBy('key');
        $sectionIds = collect($keys)
            ->map(fn (string $key): ?int => $sections->get($key)?->getKey())
            ->filter()
            ->values()
            ->all();

        if ($sectionIds !== []) {
            $page->forceFill(['sections_id' => $sectionIds])->saveQuietly();
        }
    }

    private function markLegacyPageDynamic(Page $page, string $template): void
    {
        if ($page->type === 'static' && ($page->sections_id === null || $page->sections_id === [])) {
            $page->forceFill([
                'type' => 'dynamic',
                'template' => $page->template === 'default' ? $template : $page->template,
            ])->saveQuietly();
        }
    }

    /**
     * @param  array<string,mixed>  $content
     */
    private function seedCryptoP2p(Page $page, array $content): void
    {
        $hero = (array) ($content['hero'] ?? []);
        $this->seedPageSection(
            $page,
            'crypto-hero',
            $hero,
            [],
            ['title', 'description'],
            0,
        );

        $features = (array) ($content['features'] ?? []);
        $featureItems = [];

        foreach ((array) ($features['cards'] ?? []) as $audience => $cards) {
            foreach ((array) $cards as $card) {
                if (is_array($card)) {
                    $featureItems[] = $card + ['audience' => $audience];
                }
            }
        }

        $this->seedPageSection(
            $page,
            'crypto-features',
            $features,
            $featureItems,
            ['title', 'description', 'cards'],
            10,
        );

        $offers = (array) ($content['offers'] ?? []);
        $offerItems = [];

        foreach (['buy' => 'buy_offers', 'sell' => 'sell_offers'] as $direction => $configKey) {
            foreach ((array) ($offers[$configKey] ?? []) as $offer) {
                if (is_array($offer)) {
                    $offerItems[] = $offer + ['direction' => $direction];
                }
            }
        }

        $this->seedPageSection(
            $page,
            'crypto-offers',
            $offers,
            $offerItems,
            ['title', 'description', 'buy_offers', 'sell_offers'],
            20,
        );

        $tradeRoom = (array) ($content['trade_room'] ?? []);
        $this->seedPageSection(
            $page,
            'crypto-trade-room',
            $tradeRoom,
            [],
            ['title', 'description'],
            30,
        );

        $adBuilder = (array) ($content['ad_builder'] ?? []);
        $this->seedPageSection(
            $page,
            'crypto-ad-builder',
            $adBuilder,
            [],
            ['title', 'description'],
            40,
        );

        $faqWaitlist = (array) ($content['faq_waitlist'] ?? []);
        $this->seedPageSection(
            $page,
            'crypto-faq-waitlist',
            $faqWaitlist,
            (array) ($faqWaitlist['faq'] ?? []),
            ['title', 'faq'],
            50,
        );
    }

    /**
     * @param  array<string,mixed>  $section
     * @param  array<int,array<string,mixed>>  $items
     * @param  array<int,string>  $excludedDataKeys
     */
    private function seedPageSection(
        Page $page,
        string $key,
        array $section,
        array $items,
        array $excludedDataKeys,
        int $sortOrder,
    ): void {
        $data = array_diff_key($section, array_flip($excludedDataKeys));
        $record = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => $key],
            [
                'title' => $section['title'] ?? null,
                'subtitle' => $section['description'] ?? null,
                'data' => $data,
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ],
        );

        if ($items === [] || $record->items()->exists()) {
            return;
        }

        foreach (array_values($items) as $order => $item) {
            $title = $item['title'] ?? $item['question'] ?? $item['name'] ?? null;
            $subtitle = $item['text'] ?? $item['answer'] ?? null;
            $data = array_diff_key(
                $item,
                array_flip(['title', 'text', 'question', 'answer', 'icon', 'color']),
            );

            PageSectionItem::create([
                'page_section_id' => $record->id,
                'title' => $title,
                'subtitle' => $subtitle,
                'media_type' => isset($item['icon']) ? 'icon' : 'none',
                'icon' => $item['icon'] ?? null,
                'color' => $item['color'] ?? null,
                'data' => $data,
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }
    }

    private function seedHero(Page $page, array $hero): void
    {
        $section = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => 'hero'],
            [
                'title' => $hero['label'] ?? 'Greenland services',
                'subtitle' => null,
                'image' => $hero['image'] ?? null,
                'data' => [
                    'autoplay' => (bool) ($hero['autoplay'] ?? true),
                    'interval' => (int) ($hero['interval'] ?? 7000),
                    'disclaimer' => $hero['disclaimer'] ?? null,
                ],
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => 0,
            ],
        );

        if ($section->items()->exists()) {
            $this->command?->warn('The home hero already has slides. Nothing was changed.');

            return;
        }

        foreach (array_values((array) ($hero['slides'] ?? [])) as $order => $slide) {
            PageSectionItem::create([
                'page_section_id' => $section->id,
                'title' => $slide['title'],
                'subtitle' => $slide['description'] ?? null,
                'media_type' => ! empty($slide['image']) ? 'image' : 'none',
                'image' => $slide['image'] ?? null,
                'color' => $slide['from'] ?? null,
                'data' => [
                    'key' => $slide['key'] ?? null,
                    'badge' => $slide['badge'] ?? null,
                    'color_to' => $slide['to'] ?? null,
                    'cta' => $slide['cta'] ?? null,
                    'cta2' => $slide['cta2'] ?? null,
                    'screen' => $slide['screen'] ?? null,
                ],
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }

        $this->command?->info('Home hero seeded with '.count($hero['slides'] ?? []).' slides.');
    }

    private function seedFeatures(Page $page, array $features): void
    {
        $section = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => 'features'],
            [
                'title' => $features['title'] ?? null,
                'subtitle' => $features['description'] ?? null,
                'data' => [
                    'eyebrow' => $features['eyebrow'] ?? null,
                    'cta' => $features['cta'] ?? null,
                    'disclaimer' => $features['disclaimer'] ?? null,
                    'services_duration' => (int) ($features['services_duration'] ?? 44),
                ],
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        if ($section->items()->exists()) {
            $this->command?->warn('The home features section already has items. Nothing was changed.');

            return;
        }

        $featureItems = array_values((array) ($features['features'] ?? []));
        $serviceItems = array_values((array) ($features['services'] ?? []));

        foreach ($featureItems as $order => $feature) {
            $this->createFeatureItem($section, $feature, 'feature', $order);
        }

        foreach ($serviceItems as $order => $service) {
            $this->createFeatureItem($section, $service, 'service', count($featureItems) + $order);
        }

        $this->command?->info(
            'Home features seeded with '.count($featureItems).' cards and '.count($serviceItems).' services.',
        );
    }

    private function createFeatureItem(PageSection $section, array $item, string $type, int $order): void
    {
        $image = $item['image'] ?? null;
        $icon = $item['icon'] ?? null;
        $isService = $type === 'service';

        PageSectionItem::create([
            'page_section_id' => $section->id,
            'title' => $isService ? ($item['label'] ?? null) : ($item['title'] ?? null),
            'subtitle' => $isService ? null : ($item['text'] ?? null),
            'media_type' => ! empty($image) ? 'image' : (! empty($icon) ? 'icon' : 'none'),
            'image' => $image,
            'icon' => $icon,
            'color' => $item['tone'] ?? null,
            'data' => [
                'type' => $type,
                'image_alt' => $item['image_alt'] ?? null,
            ],
            'is_active' => true,
            'sort_order' => $order,
        ]);
    }

    private function seedActions(Page $page, array $actions): void
    {
        $section = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => 'actions'],
            [
                'title' => $actions['title'] ?? null,
                'subtitle' => $actions['description'] ?? null,
                'data' => ['interval' => (int) ($actions['interval'] ?? 7000)],
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => 20,
            ],
        );

        if ($section->items()->exists()) {
            $this->command?->warn('The home actions section already has items. Nothing was changed.');

            return;
        }

        foreach (array_values((array) ($actions['actions'] ?? [])) as $order => $action) {
            PageSectionItem::create([
                'page_section_id' => $section->id,
                'title' => $action['title'] ?? null,
                'subtitle' => $action['text'] ?? null,
                'media_type' => 'none',
                'color' => $action['tone'] ?? null,
                'data' => [
                    'type' => 'action',
                    'scene' => $action['scene'] ?? null,
                    'label' => $action['label'] ?? null,
                    'meta' => $action['meta'] ?? null,
                    'cta' => $action['cta'] ?? null,
                ],
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }

        $this->command?->info('Home actions seeded with '.count($actions['actions'] ?? []).' entries.');
    }

    private function seedHow(Page $page, array $how): void
    {
        $section = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => 'how-it-works'],
            [
                'title' => $how['title'] ?? null,
                'subtitle' => $how['subtitle'] ?? null,
                'data' => [
                    'cta' => $how['cta'] ?? null,
                    'disclaimer' => $how['disclaimer'] ?? null,
                ],
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        if ($section->items()->exists()) {
            $this->command?->warn('"How it works" already has steps. Nothing was changed.');

            return;
        }

        foreach (array_values((array) ($how['steps'] ?? [])) as $order => $step) {
            PageSectionItem::create([
                'page_section_id' => $section->id,
                'title' => $step['title'],
                'subtitle' => $step['text'] ?? null,
                'media_type' => 'none',
                'color' => $step['tone'] ?? null,
                'data' => [
                    'who' => $step['who'] ?? null,
                    'highlight' => (bool) ($step['highlight'] ?? false),
                    'art' => $step['art'] ?? null,
                ],
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }

        $this->command?->info('"How it works" seeded with '.count($how['steps'] ?? []).' steps.');
    }

    /**
     * @param  array<string,mixed>  $services
     */
    private function seedServices(Page $page, array $services): void
    {
        $section = PageSection::firstOrCreate(
            ['page_id' => $page->id, 'key' => 'services'],
            [
                'title' => $services['title'] ?? null,
                'subtitle' => $services['description'] ?? null,
                'data' => [
                    'play_all_label' => $services['play_all_label'] ?? 'Play all',
                    'disclaimer' => $services['disclaimer'] ?? null,
                ],
                'layout' => 'default',
                'background' => null,
                'is_active' => true,
                'sort_order' => 15,
            ],
        );

        if ($section->items()->exists()) {
            $this->command?->warn('The home services section already has items. Nothing was changed.');

            return;
        }

        foreach (array_values((array) ($services['services'] ?? [])) as $order => $service) {
            $flow = array_values((array) ($service['flow'] ?? []));

            PageSectionItem::create([
                'page_section_id' => $section->id,
                'title' => $service['name'] ?? null,
                'subtitle' => $service['description'] ?? null,
                'media_type' => 'icon',
                'icon' => $service['icon'] ?? null,
                'color' => $service['tone'] ?? null,
                'data' => [
                    'type' => 'service',
                    'filled' => (bool) ($service['filled'] ?? false),
                    'wide' => (bool) ($service['wide'] ?? false),
                    'price' => $service['price'] ?? null,
                    'note' => $service['note'] ?? null,
                    'flow' => $flow,
                    'speed' => $service['speed'] ?? null,
                    'url' => $service['url'] ?? null,
                ],
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }

        $this->command?->info('Home services seeded with '.count($services['services'] ?? []).' cards.');
    }
}
