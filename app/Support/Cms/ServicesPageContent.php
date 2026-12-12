<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Support\Cms\Concerns\SanitizesContent;

class ServicesPageContent
{
    use SanitizesContent;

    private const SECTION_KEYS = [
        'hero' => 'services-page-hero',
        'benefits' => 'services-page-benefits',
        'how' => 'services-page-how',
        'faq' => 'services-page-faq',
        'cta' => 'services-page-cta',
    ];

    private const ITEM_KEYS = [
        'hero' => 'highlights',
        'benefits' => 'cards',
        'how' => 'steps',
        'faq' => 'faqs',
    ];

    private const SUPPORTED_ICONS = [
        'check',
        'file-text',
        'globe',
        'message-circle',
        'search',
    ];

    /**
     * @return array<string,array<string,mixed>>
     */
    public function resolve(string $pageSlug = 'services'): array
    {
        $defaults = (array) config('greenland.services_page', []);
        $sections = PageSection::query()
            ->whereIn('key', array_values(self::SECTION_KEYS))
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->get()
            ->keyBy('key');

        $resolved = [];

        foreach (self::SECTION_KEYS as $name => $key) {
            $section = $sections->get($key);
            $settings = $this->settings((array) ($defaults[$name] ?? []), $section);
            $sectionData = [
                'source' => $settings['source'],
                'eyebrow' => $this->text($settings['eyebrow'] ?? null, 80),
                'title' => $this->text($settings['title'] ?? null, 180),
                'description' => $this->text($settings['description'] ?? null, 500),
            ];

            if (isset(self::ITEM_KEYS[$name])) {
                $itemKey = self::ITEM_KEYS[$name];
                $sectionData['items'] = $this->items(
                    $section,
                    array_values(array_filter((array) ($settings[$itemKey] ?? []), 'is_array')),
                );
            }

            if (in_array($name, ['hero', 'cta'], true)) {
                $sectionData['primary_cta'] = $this->link($settings['primary_cta'] ?? null)
                    ?? ['label' => 'Explore services', 'url' => '#gl-services'];
                $sectionData['secondary_cta'] = $this->link($settings['secondary_cta'] ?? null)
                    ?? ['label' => 'Safety and rules', 'url' => '/safety'];
            }

            $resolved[$name] = $sectionData;
        }

        return $resolved;
    }

    /**
     * @param  array<string,mixed>  $defaults
     * @return array<string,mixed>
     */
    private function settings(array $defaults, ?PageSection $section): array
    {
        if ($section === null) {
            return ['source' => 'config'] + $defaults;
        }

        $settings = array_merge($defaults, (array) ($section->data ?? []));

        if (filled($section->title)) {
            $settings['title'] = $section->title;
        }

        if (filled($section->subtitle)) {
            $settings['description'] = $section->subtitle;
        }

        return ['source' => 'database'] + $settings;
    }

    /**
     * @param  array<int,array<string,mixed>>  $defaults
     * @return array<int,array{title:string,text:string,icon:string}>
     */
    private function items(?PageSection $section, array $defaults): array
    {
        $items = $section !== null && $section->activeItems->isNotEmpty()
            ? $section->activeItems->map(fn (PageSectionItem $item): array => array_merge(
                (array) ($item->data ?? []),
                [
                    'title' => $item->title,
                    'text' => $item->subtitle,
                    'icon' => $item->icon,
                ],
            ))->all()
            : $defaults;

        $resolved = [];

        foreach (array_slice($items, 0, 12) as $item) {
            $title = $this->text($item['title'] ?? $item['question'] ?? null, 120);

            if ($title === '') {
                continue;
            }

            $icon = $this->text($item['icon'] ?? null, 40);

            $resolved[] = [
                'title' => $title,
                'text' => $this->text($item['text'] ?? $item['answer'] ?? null, 600),
                'icon' => in_array($icon, self::SUPPORTED_ICONS, true) ? $icon : 'check',
            ];
        }

        return $resolved;
    }
}
