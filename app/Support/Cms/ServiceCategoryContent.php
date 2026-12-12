<?php

namespace App\Support\Cms;

use App\Models\Page;
use App\Models\PageSection;

class ServiceCategoryContent
{
    private const SUPPORTED_ICONS = [
        'bolt',
        'chart-bar',
        'check',
        'clock',
        'gift',
        'globe',
        'key-round',
        'message-circle',
        'pencil',
        'search',
        'shield-check',
        'signal',
        'smartphone',
        'users',
        'wallet',
    ];

    public function __construct(private ServicesContent $servicesContent) {}

    /**
     * @return array<string,mixed>|null
     */
    public function resolve(string $category): ?array
    {
        $defaults = config('greenland.service_pages.'.$category);

        if (! is_array($defaults)) {
            return null;
        }

        $page = Page::query()->where('slug', 'service-'.$category)->first();

        if ($page !== null && (
            ! $page->is_published
            || ($page->published_at !== null && $page->published_at->isFuture())
        )) {
            return null;
        }

        $section = $page?->sections()
            ->where('key', 'service-category')
            ->where('is_active', true)
            ->first();

        $settings = $defaults;

        if ($section instanceof PageSection) {
            $settings = array_merge($defaults, (array) $section->data);
            $settings['title'] = filled($section->title) ? $section->title : ($defaults['title'] ?? null);
            $settings['description'] = filled($section->subtitle) ? $section->subtitle : ($defaults['description'] ?? null);
            $settings['home_service'] = $defaults['home_service'] ?? '';
            $settings['meta'] = $defaults['meta'] ?? [];
        }

        $homeServices = $this->servicesContent->resolve('home')['services'];
        $homeService = collect($homeServices)->firstWhere('name', $defaults['home_service'] ?? '');

        if (! is_array($homeService)) {
            $homeService = collect((array) config('greenland.home.services.services', []))
                ->firstWhere('name', $defaults['home_service'] ?? '');
        }

        $homeService = is_array($homeService) ? $homeService : [];
        $metaTitle = $page !== null && filled($page->meta_title)
            ? $page->meta_title
            : data_get($defaults, 'meta.title');
        $metaDescription = $page !== null && filled($page->meta_description)
            ? $page->meta_description
            : data_get($defaults, 'meta.description');

        return [
            'source' => $section instanceof PageSection ? 'database' : 'config',
            'eyebrow' => $this->text($settings['eyebrow'] ?? null, 80),
            'title' => $this->text($settings['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 500),
            'comparison_title' => $this->text($settings['comparison_title'] ?? null, 120),
            'comparison_description' => $this->text($settings['comparison_description'] ?? null, 300),
            'comparison' => $this->comparison($settings['comparison'] ?? null),
            'listings' => $this->listings($settings['listings'] ?? null),
            'steps' => $this->steps($settings['steps'] ?? null),
            'notice' => $this->text($settings['notice'] ?? null, 500),
            'faqs' => $this->faqs($settings['faqs'] ?? null),
            'service' => [
                'name' => $this->text($homeService['name'] ?? $defaults['home_service'] ?? null, 60),
                'icon' => $this->icon($homeService['icon'] ?? null),
                'tone' => $this->color($homeService['tone'] ?? null),
                'price' => $this->text($homeService['price'] ?? null, 60),
                'description' => $this->text($homeService['description'] ?? null, 300),
                'note' => $this->text($homeService['note'] ?? null, 180),
                'speed' => $this->text($homeService['speed'] ?? null, 60),
                'flow' => $this->flow($homeService['flow'] ?? null),
            ],
            'meta' => [
                'title' => $this->text($metaTitle, 160),
                'description' => $this->text($metaDescription, 300),
            ],
            'primary_cta' => [
                'label' => __('Compare service details'),
                'url' => '#service-details',
            ],
            'secondary_cta' => [
                'label' => __('Browse all services'),
                'url' => route('services'),
            ],
        ];
    }

    /**
     * @return array<int,array{label:string,detail:string}>
     */
    private function comparison(mixed $value): array
    {
        $items = [];

        foreach (array_slice(is_array($value) ? $value : [], 0, 8) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = $this->text($item['label'] ?? null, 90);
            $detail = $this->text($item['detail'] ?? null, 360);

            if ($label !== '' && $detail !== '') {
                $items[] = ['label' => $label, 'detail' => $detail];
            }
        }

        return $items;
    }

    /**
     * @return array<int,array{type:string,title:string,detail:string,price:string}>
     */
    private function listings(mixed $value): array
    {
        $listings = [];

        foreach (array_slice(is_array($value) ? $value : [], 0, 12) as $listing) {
            if (! is_array($listing)) {
                continue;
            }

            $type = $this->text($listing['type'] ?? null, 60);
            $title = $this->text($listing['title'] ?? null, 120);
            $detail = $this->text($listing['detail'] ?? null, 360);

            if ($type === '' || $title === '' || $detail === '') {
                continue;
            }

            $listings[] = [
                'type' => $type,
                'title' => $title,
                'detail' => $detail,
                'price' => $this->text($listing['price'] ?? null, 80),
            ];
        }

        return $listings;
    }

    /**
     * @return array<int,array{title:string,detail:string}>
     */
    private function steps(mixed $value): array
    {
        $steps = [];

        foreach (array_slice(is_array($value) ? $value : [], 0, 6) as $step) {
            if (! is_array($step)) {
                continue;
            }

            $title = $this->text($step['title'] ?? null, 90);
            $detail = $this->text($step['detail'] ?? null, 360);

            if ($title !== '' && $detail !== '') {
                $steps[] = ['title' => $title, 'detail' => $detail];
            }
        }

        return $steps;
    }

    /**
     * @return array<int,array{question:string,answer:string}>
     */
    private function faqs(mixed $value): array
    {
        $faqs = [];

        foreach (array_slice(is_array($value) ? $value : [], 0, 8) as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = $this->text($faq['question'] ?? null, 180);
            $answer = $this->text($faq['answer'] ?? null, 500);

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faqs;
    }

    /**
     * @return array<int,array{icon:string,label:string}>
     */
    private function flow(mixed $value): array
    {
        $flow = [];

        foreach (array_slice(is_array($value) ? $value : [], 0, 3) as $step) {
            if (! is_array($step)) {
                continue;
            }

            $label = $this->text($step['label'] ?? null, 50);

            if ($label === '') {
                continue;
            }

            $flow[] = [
                'icon' => $this->icon($step['icon'] ?? null),
                'label' => $label,
            ];
        }

        return $flow;
    }

    private function text(mixed $value, int $maxLength): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $maxLength);
    }

    private function icon(mixed $value): string
    {
        $icon = is_string($value) ? trim($value) : '';

        return in_array($icon, self::SUPPORTED_ICONS, true) ? $icon : 'globe';
    }

    private function color(mixed $value): string
    {
        return is_string($value) && preg_match('~^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', trim($value))
            ? trim($value)
            : '#16a34a';
    }
}
