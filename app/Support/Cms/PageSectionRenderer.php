<?php

namespace App\Support\Cms;

use App\Models\Page;

class PageSectionRenderer
{
    /**
     * @var array<string, array<string, array{mode:string, component:string, content?:string, extra?:array<string,string>}>>
     */
    private const SECTION_COMPONENTS = [
        'home' => [
            'hero' => ['mode' => 'page', 'component' => 'home.hero'],
            'features' => ['mode' => 'page', 'component' => 'home.features'],
            'services' => ['mode' => 'page', 'component' => 'home.services'],
            'actions' => ['mode' => 'page', 'component' => 'home.actions'],
            'how-it-works' => ['mode' => 'page', 'component' => 'home.how-it-works'],
        ],
        'business' => [
            'business-hero' => ['mode' => 'section', 'component' => 'business.hero', 'content' => 'hero'],
            'business-benefits' => ['mode' => 'section', 'component' => 'business.benefits', 'content' => 'benefits'],
            'business-advantages' => ['mode' => 'section', 'component' => 'business.advantages', 'content' => 'advantages'],
            'business-crypto-preview' => ['mode' => 'section', 'component' => 'business.crypto-preview', 'content' => 'crypto_preview'],
            'business-pricing' => ['mode' => 'section', 'component' => 'business.pricing', 'content' => 'pricing'],
            'business-faq' => ['mode' => 'section', 'component' => 'business.faq-cta', 'content' => 'faq'],
        ],
        'crypto-p2p' => [
            'crypto-hero' => ['mode' => 'crypto-hero', 'component' => 'crypto.hero', 'content' => 'hero', 'extra' => ['offers' => 'offers']],
            'crypto-features' => ['mode' => 'section', 'component' => 'crypto.features', 'content' => 'features'],
            'crypto-offers' => ['mode' => 'section', 'component' => 'crypto.offers', 'content' => 'offers'],
            'crypto-trade-room' => ['mode' => 'section', 'component' => 'crypto.trade-room', 'content' => 'trade_room'],
            'crypto-ad-builder' => ['mode' => 'section', 'component' => 'crypto.ad-builder', 'content' => 'ad_builder'],
            'crypto-faq-waitlist' => ['mode' => 'section', 'component' => 'crypto.faq-waitlist', 'content' => 'faq_waitlist'],
        ],
        'safety' => [
            'safety-hero' => ['mode' => 'section', 'component' => 'safety.hero', 'content' => 'hero'],
            'safety-protections' => ['mode' => 'section', 'component' => 'safety.protections', 'content' => 'protections'],
            'safety-order-guide' => ['mode' => 'section', 'component' => 'safety.order-guide', 'content' => 'order_guide'],
            'safety-guidelines' => ['mode' => 'section', 'component' => 'safety.guidelines', 'content' => 'guidelines'],
            'safety-service-rules' => ['mode' => 'section', 'component' => 'safety.service-rules', 'content' => 'service_rules'],
            'safety-faq' => ['mode' => 'section', 'component' => 'safety.faq', 'content' => 'faq'],
            'safety-support' => ['mode' => 'section', 'component' => 'safety.support', 'content' => 'support'],
        ],
        'services' => [
            'services-page-hero' => ['mode' => 'section', 'component' => 'services-page.hero', 'content' => 'hero'],
            'services-page-home-services' => ['mode' => 'page', 'component' => 'home.services'],
            'services-page-benefits' => ['mode' => 'section', 'component' => 'services-page.benefits', 'content' => 'benefits'],
            'services-page-how' => ['mode' => 'section', 'component' => 'services-page.how', 'content' => 'how'],
            'services-page-faq' => ['mode' => 'section', 'component' => 'services-page.faq', 'content' => 'faq'],
            'services-page-cta' => ['mode' => 'section', 'component' => 'services-page.cta', 'content' => 'cta'],
        ],
        'service-category' => [
            'service-category' => ['mode' => 'service-category', 'component' => 'service-category.page', 'content' => 'service'],
        ],
    ];

    /**
     * @return array<int, string>
     */
    public static function availableKeys(string $template): array
    {
        return array_keys(self::SECTION_COMPONENTS[$template] ?? []);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<int, array<string, mixed>>
     */
    public function render(?Page $page, string $template, array $content = []): array
    {
        $template = $page !== null && $page->template !== 'default'
            ? $page->template
            : $template;
        $components = self::SECTION_COMPONENTS[$template] ?? [];

        if ($components === []) {
            return [];
        }

        $records = $page?->orderedSections(activeOnly: false);
        $sectionKeys = $records?->isNotEmpty()
            ? $records->where('is_active', true)->pluck('key')->all()
            : array_keys($components);
        $rendered = [];

        foreach ($sectionKeys as $key) {
            $definition = $components[$key] ?? null;

            if ($definition === null) {
                continue;
            }

            if ($definition['mode'] === 'page') {
                $rendered[] = [
                    'mode' => 'page',
                    'component' => $definition['component'],
                    'page' => $template === 'services' ? 'home' : ($page?->slug ?? 'home'),
                ];

                continue;
            }

            $contentKey = $definition['content'];

            if (! array_key_exists($contentKey, $content)) {
                continue;
            }

            $entry = [
                'mode' => $definition['mode'],
                'component' => $definition['component'],
                'section' => $content[$contentKey],
            ];

            foreach ($definition['extra'] ?? [] as $property => $extraContentKey) {
                if (array_key_exists($extraContentKey, $content)) {
                    $entry[$property] = $content[$extraContentKey];
                }
            }

            $rendered[] = $entry;
        }

        return $rendered;
    }
}
