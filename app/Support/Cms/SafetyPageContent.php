<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Support\Cms\Concerns\SanitizesContent;

class SafetyPageContent
{
    use SanitizesContent;

    private const SECTION_KEYS = [
        'hero' => 'safety-hero',
        'protections' => 'safety-protections',
        'order_guide' => 'safety-order-guide',
        'guidelines' => 'safety-guidelines',
        'service_rules' => 'safety-service-rules',
        'faq' => 'safety-faq',
        'support' => 'safety-support',
    ];

    private const ITEM_KEYS = [
        'hero' => 'checkpoints',
        'protections' => 'cards',
        'order_guide' => 'steps',
        'guidelines' => 'cards',
        'service_rules' => 'categories',
        'faq' => 'faqs',
    ];

    private const SUPPORTED_ICONS = [
        'badge-check',
        'check',
        'clipboard-check',
        'credit-card',
        'file-check-2',
        'file-text',
        'globe',
        'list-checks',
        'lock-keyhole',
        'message-circle',
        'shield-alert',
        'shield-check',
        'smartphone',
        'users',
        'wallet',
    ];

    /**
     * @return array<string,array<string,mixed>>
     */
    public function resolve(string $pageSlug = 'safety'): array
    {
        $defaults = (array) config('greenland.safety_page', []);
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

            if ($name === 'hero') {
                $sectionData['primary_cta'] = $this->link($settings['primary_cta'] ?? null)
                    ?? ['label' => 'How order safety works', 'url' => '#safety-order-guide'];
                $sectionData['secondary_cta'] = $this->link($settings['secondary_cta'] ?? null)
                    ?? ['label' => 'Read the safety checklist', 'url' => '#safety-guidelines'];
            }

            if ($name === 'protections') {
                $sectionData['disclaimer'] = $this->text($settings['disclaimer'] ?? null, 300);
            }

            if ($name === 'service_rules') {
                $sectionData['notice'] = $this->text($settings['notice'] ?? null, 400);
                $sectionData['crypto_cta'] = $this->link($settings['crypto_cta'] ?? null)
                    ?? ['label' => 'View the Crypto P2P preview', 'url' => '/crypto-p2p'];
            }

            if ($name === 'support') {
                $sectionData['primary_cta'] = $this->link($settings['primary_cta'] ?? null)
                    ?? ['label' => 'Sign in for support', 'url' => '/login'];
                $sectionData['secondary_cta'] = $this->link($settings['secondary_cta'] ?? null)
                    ?? ['label' => 'Back to Greenland', 'url' => '/'];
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
     * @return array<int,array{title:string,text:string,icon:string,badge:string}>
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

            $resolved[] = [
                'title' => $title,
                'text' => $this->text($item['text'] ?? $item['answer'] ?? null, 600),
                'icon' => $this->icon($item['icon'] ?? null),
                'badge' => $this->text($item['badge'] ?? null, 60),
            ];
        }

        return $resolved;
    }

    private function icon(mixed $value): string
    {
        $icon = $this->text($value, 40);

        return in_array($icon, self::SUPPORTED_ICONS, true) ? $icon : 'shield-check';
    }
}
