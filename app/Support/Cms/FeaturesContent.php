<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;

class FeaturesContent
{
    private const MAX_FEATURES = 12;

    private const MAX_SERVICES = 24;

    private const SUPPORTED_ICONS = [
        'badge-check',
        'briefcase',
        'circle-help',
        'clipboard-check',
        'gift',
        'globe',
        'info',
        'layers',
        'life-buoy',
        'lock',
        'message-circle',
        'monitor',
        'play',
        'repeat',
        'server',
        'share-2',
        'shield-check',
        'signal',
        'smartphone',
        'users',
        'wallet',
    ];

    /**
     * @return array{
     *     source:string,
     *     eyebrow:string,
     *     title:string,
     *     description:string,
     *     cta:?array{label:string,url:string},
     *     disclaimer:string,
     *     services_duration:int,
     *     features:array<int,array{title:string,text:string,icon:string,tone:string,image:?string,image_alt:string}>,
     *     services:array<int,array{label:string,icon:string,tone:string,image:?string}>
     * }
     */
    public function resolve(string $pageSlug = 'home'): array
    {
        $fromDatabase = rescue(
            fn (): ?array => $this->fromDatabase($pageSlug),
            null,
            app()->isProduction(),
        );

        if ($fromDatabase !== null && ($fromDatabase['features'] !== [] || $fromDatabase['services'] !== [])) {
            return $fromDatabase;
        }

        $config = (array) config('greenland.home.features', []);

        return $this->build(
            $config,
            (array) ($config['features'] ?? []),
            (array) ($config['services'] ?? []),
            'config',
        );
    }

    private function fromDatabase(string $pageSlug): ?array
    {
        $section = PageSection::query()
            ->where('key', 'features')
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->first();

        if (! $section) {
            return null;
        }

        $items = $section->activeItems
            ->map(function (PageSectionItem $item): ?array {
                $data = (array) ($item->data ?? []);
                $type = $data['type'] ?? null;

                if (! in_array($type, ['feature', 'service'], true)) {
                    return null;
                }

                return [
                    'type' => $type,
                    'title' => $item->title,
                    'label' => $item->title,
                    'text' => $item->subtitle,
                    'icon' => $item->icon,
                    'image' => $item->media_type === 'image' ? $item->image : null,
                    'tone' => $item->color,
                    'image_alt' => $data['image_alt'] ?? null,
                ];
            })
            ->filter()
            ->values();

        $settings = (array) ($section->data ?? []);
        $settings['title'] = $section->title;
        $settings['description'] = $section->subtitle;

        return $this->build(
            $settings,
            $items->where('type', 'feature')->values()->all(),
            $items->where('type', 'service')->values()->all(),
            'database',
        );
    }

    /**
     * @param  array<int,mixed>  $rawFeatures
     * @param  array<int,mixed>  $rawServices
     * @return array{
     *     source:string,
     *     eyebrow:string,
     *     title:string,
     *     description:string,
     *     cta:?array{label:string,url:string},
     *     disclaimer:string,
     *     services_duration:int,
     *     features:array<int,array{title:string,text:string,icon:string,tone:string,image:?string,image_alt:string}>,
     *     services:array<int,array{label:string,icon:string,tone:string,image:?string}>
     * }
     */
    private function build(array $settings, array $rawFeatures, array $rawServices, string $source): array
    {
        $defaults = (array) config('greenland.home.features', []);

        $features = collect($rawFeatures)
            ->map(fn (mixed $feature): ?array => $this->feature(is_array($feature) ? $feature : []))
            ->filter()
            ->take(self::MAX_FEATURES)
            ->values()
            ->all();

        $services = collect($rawServices)
            ->map(fn (mixed $service): ?array => $this->service(is_array($service) ? $service : []))
            ->filter()
            ->take(self::MAX_SERVICES)
            ->values()
            ->all();

        return [
            'source' => $source,
            'eyebrow' => $this->text($settings['eyebrow'] ?? null, 80)
                ?: $this->text($defaults['eyebrow'] ?? null, 80),
            'title' => $this->text($settings['title'] ?? null, 160)
                ?: $this->text($defaults['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 400)
                ?: $this->text($defaults['description'] ?? null, 400),
            'cta' => $this->link($settings['cta'] ?? $defaults['cta'] ?? null),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 240)
                ?: $this->text($defaults['disclaimer'] ?? null, 240),
            'services_duration' => max(20, min(120, (int) ($settings['services_duration'] ?? $defaults['services_duration'] ?? 44))),
            'features' => $features,
            'services' => $services,
        ];
    }

    /**
     * @return array{title:string,text:string,icon:string,tone:string,image:?string,image_alt:string}|null
     */
    private function feature(array $raw): ?array
    {
        $title = $this->text($raw['title'] ?? null, 80);

        if ($title === '') {
            return null;
        }

        $image = $this->image($raw['image'] ?? null);

        return [
            'title' => $title,
            'text' => $this->text($raw['text'] ?? null, 300),
            'icon' => $this->icon($raw['icon'] ?? null, 'circle-help'),
            'tone' => $this->color($raw['tone'] ?? null, '#16a34a'),
            'image' => $image,
            'image_alt' => $image
                ? ($this->text($raw['image_alt'] ?? null, 80) ?: $title)
                : '',
        ];
    }

    /**
     * @return array{label:string,icon:string,tone:string,image:?string}|null
     */
    private function service(array $raw): ?array
    {
        $label = $this->text($raw['label'] ?? $raw['title'] ?? null, 50);

        if ($label === '') {
            return null;
        }

        return [
            'label' => $label,
            'icon' => $this->icon($raw['icon'] ?? null, 'layers'),
            'tone' => $this->color($raw['tone'] ?? null, '#16a34a'),
            'image' => $this->image($raw['image'] ?? null),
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

    private function image(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $path = trim($value);

        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        if (preg_match('~^(?://|[a-z][a-z0-9+.\-]*:)~i', $path)) {
            return null;
        }

        return asset(ltrim($path, '/'));
    }

    /**
     * @return array{label:string,url:string}|null
     */
    private function link(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $label = $this->text($value['label'] ?? null, 40);

        if ($label === '') {
            return null;
        }

        return [
            'label' => $label,
            'url' => $this->url($value['url'] ?? null),
        ];
    }

    private function url(mixed $value): string
    {
        $url = is_string($value) ? trim($value) : '';

        return preg_match('~^(?:/(?!/)|#|https?://)~i', $url) ? $url : '#';
    }
}
