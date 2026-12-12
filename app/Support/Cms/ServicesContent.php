<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;

class ServicesContent
{
    private const MAX_SERVICES = 12;

    private const SUPPORTED_ICONS = [
        'bolt',
        'chart-bar',
        'check',
        'clock',
        'chevron-right',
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

    /**
     * @return array{
     *     source:string,
     *     title:string,
     *     description:string,
     *     play_all_label:string,
     *     disclaimer:string,
     *     services:array<int,array{
     *         name:string,
     *         icon:string,
     *         tone:string,
     *         filled:bool,
     *         wide:bool,
     *         price:string,
     *         description:string,
     *         note:string,
     *         flow:array<int,array{icon:string,label:string}>,
     *         speed:string,
     *         url:string
     *     }>
     * }
     */
    public function resolve(string $pageSlug = 'home'): array
    {
        $fromDatabase = rescue(
            fn (): ?array => $this->fromDatabase($pageSlug),
            null,
            app()->isProduction(),
        );

        if ($fromDatabase !== null && $fromDatabase['services'] !== []) {
            return $this->build($fromDatabase, $fromDatabase['services'], 'database');
        }

        $config = (array) config('greenland.home.services', []);

        return $this->build($config, (array) ($config['services'] ?? []), 'config');
    }

    /**
     * @return array{
     *     title:mixed,
     *     description:mixed,
     *     play_all_label:mixed,
     *     disclaimer:mixed,
     *     services:array<int,array<string,mixed>>
     * }|null
     */
    private function fromDatabase(string $pageSlug): ?array
    {
        $section = PageSection::query()
            ->where('key', 'services')
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->first();

        if (! $section) {
            return null;
        }

        $services = [];

        foreach ($section->activeItems as $item) {
            if (! $item instanceof PageSectionItem) {
                continue;
            }

            $data = (array) $item->getAttribute('data');

            if (($data['type'] ?? null) !== 'service') {
                continue;
            }

            $services[] = [
                'name' => $item->title,
                'icon' => $item->icon,
                'tone' => $item->color,
                'filled' => $data['filled'] ?? false,
                'wide' => $data['wide'] ?? false,
                'price' => $data['price'] ?? null,
                'description' => $item->subtitle,
                'note' => $data['note'] ?? null,
                'flow' => $data['flow'] ?? [],
                'speed' => $data['speed'] ?? null,
                'url' => $data['url'] ?? null,
            ];
        }

        $settings = (array) ($section->data ?? []);
        $settings['title'] = $section->title;
        $settings['description'] = $section->subtitle;

        return $this->build($settings, $services, 'database');
    }

    /**
     * @param  array<array-key,mixed>  $settings
     * @param  array<int,mixed>  $rawServices
     * @return array{
     *     source:string,
     *     title:string,
     *     description:string,
     *     play_all_label:string,
     *     disclaimer:string,
     *     services:array<int,array{
     *         name:string,
     *         icon:string,
     *         tone:string,
     *         filled:bool,
     *         wide:bool,
     *         price:string,
     *         description:string,
     *         note:string,
     *         flow:array<int,array{icon:string,label:string}>,
     *         speed:string,
     *         url:string
     *     }>
     * }
     */
    private function build(array $settings, array $rawServices, string $source): array
    {
        $defaults = (array) config('greenland.home.services', []);

        $services = [];

        foreach ($rawServices as $rawService) {
            if (! is_array($rawService)) {
                continue;
            }

            $service = $this->service($rawService);

            if ($service !== null) {
                $services[] = $service;
            }

            if (count($services) === self::MAX_SERVICES) {
                break;
            }
        }

        return [
            'source' => $source,
            'title' => $this->text($settings['title'] ?? null, 160)
                ?: $this->text($defaults['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 400)
                ?: $this->text($defaults['description'] ?? null, 400),
            'play_all_label' => $this->text($settings['play_all_label'] ?? null, 24)
                ?: $this->text($defaults['play_all_label'] ?? null, 24),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240)
                ?: $this->text($defaults['disclaimer'] ?? null, 240),
            'services' => $services,
        ];
    }

    /**
     * @param  array<string,mixed>  $raw
     * @return array{
     *     name:string,
     *     icon:string,
     *     tone:string,
     *     filled:bool,
     *     wide:bool,
     *     price:string,
     *     description:string,
     *     note:string,
     *     flow:array<int,array{icon:string,label:string}>,
     *     speed:string,
     *     url:string
     * }|null
     */
    private function service(array $raw): ?array
    {
        $name = $this->text($raw['name'] ?? $raw['title'] ?? null, 60);

        if ($name === '') {
            return null;
        }

        $flow = [];

        foreach (array_slice(is_array($raw['flow'] ?? null) ? $raw['flow'] : [], 0, 3) as $rawStep) {
            if (! is_array($rawStep)) {
                continue;
            }

            $step = $this->step($rawStep);

            if ($step !== null) {
                $flow[] = $step;
            }
        }

        if (count($flow) !== 3) {
            return null;
        }

        return [
            'name' => $name,
            'icon' => $this->icon($raw['icon'] ?? null, 'globe'),
            'tone' => $this->color($raw['tone'] ?? null, '#16a34a'),
            'filled' => filter_var($raw['filled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'wide' => filter_var($raw['wide'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'price' => $this->text($raw['price'] ?? null, 50),
            'description' => $this->text($raw['description'] ?? $raw['desc'] ?? null, 300),
            'note' => $this->text($raw['note'] ?? null, 160),
            'flow' => $flow,
            'speed' => $this->text($raw['speed'] ?? null, 60),
            'url' => $this->url($raw['url'] ?? null),
        ];
    }

    /**
     * @param  array<string,mixed>  $raw
     * @return array{icon:string,label:string}|null
     */
    private function step(array $raw): ?array
    {
        $label = $this->text($raw['label'] ?? null, 50);

        if ($label === '') {
            return null;
        }

        return [
            'icon' => $this->icon($raw['icon'] ?? null, 'check'),
            'label' => $label,
        ];
    }

    private function text(mixed $value, int $max): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    private function icon(mixed $value, string $fallback): string
    {
        $icon = is_string($value) ? trim($value) : '';

        return in_array($icon, self::SUPPORTED_ICONS, true) ? $icon : $fallback;
    }

    private function color(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('~^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', trim($value))
            ? trim($value)
            : $fallback;
    }

    private function url(mixed $value): string
    {
        $url = is_string($value) ? trim($value) : '';

        return preg_match('~^(?:/(?!/)|#|https?://)~i', $url) ? $url : '#';
    }
}
