<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use Illuminate\Support\Str;
use App\Support\Cms\Concerns\SanitizesContent;

/**
 * Resolves the home hero: database first, config defaults as the fallback.
 * Everything returned is already validated for use in the view.
 */
class HeroContent
{
     use SanitizesContent;
    private const MAX_SLIDES = 8;
    private const MAX_CHIPS = 4;
    private const MAX_ROWS = 4;

    /**
     * @return array{label:string,autoplay:bool,interval:int,disclaimer:string,source:string,slides:array<int,array<string,mixed>>}
     */
    public function resolve(string $pageSlug = 'home'): array
    {
        // A missing table (migrations not run yet) must never break the public page.
        // Failures are reported only in production, where they matter.
        $fromDatabase = rescue(fn () => $this->fromDatabase($pageSlug), null, app()->isProduction());

        if ($fromDatabase !== null && $fromDatabase['slides'] !== []) {
            return $fromDatabase;
        }

        $config = (array) config('greenland.home.hero', []);

        return $this->build($config, (array) ($config['slides'] ?? []), 'config');
    }

    private function fromDatabase(string $pageSlug): ?array
    {
        $section = PageSection::query()
            ->where('key', 'hero')
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->first();

        if (! $section) {
            return null;
        }

        $settings = array_merge($section->data ?? [], [
            'label' => $section->title,
            'image' => $section->image,
        ]);

        $slides = $section->activeItems->map(function ($item) {
            $data = $item->data ?? [];

            return [
                'key' => $data['key'] ?? null,
                'badge' => $data['badge'] ?? null,
                'title' => $item->title,
                'description' => $item->subtitle,
                'image' => $item->media_type === 'image' ? $item->image : null,
                'from' => $item->color,
                'to' => $data['color_to'] ?? null,
                'cta' => $data['cta'] ?? null,
                'cta2' => $data['cta2'] ?? null,
                'screen' => $data['screen'] ?? null,
            ];
        })->all();

        return $this->build($settings, $slides, 'database');
    }

    private function build(array $settings, array $rawSlides, string $source): array
    {
        $defaults = (array) config('greenland.home.hero', []);
        $fallbackImage = $this->image($settings['image'] ?? null);

        $slides = collect($rawSlides)
            ->map(fn ($raw) => $this->slide(is_array($raw) ? $raw : [], $fallbackImage))
            ->filter()
            ->take(self::MAX_SLIDES)
            ->values()
            ->all();

        return [
            'source' => $source,
            'label' => $this->text($settings['label'] ?? null, 80) ?: ($defaults['label'] ?? 'Services'),
            'autoplay' => filter_var($settings['autoplay'] ?? $defaults['autoplay'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'interval' => max(3000, min(20000, (int) ($settings['interval'] ?? $defaults['interval'] ?? 7000))),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 160) ?: ($defaults['disclaimer'] ?? ''),
            'slides' => $slides,
        ];
    }

    private function slide(array $raw, ?string $fallbackImage): ?array
    {
        $title = $this->text($raw['title'] ?? null, 160);

        if ($title === '') {
            return null; // a slide without a headline is not renderable
        }

        $key = $this->text($raw['key'] ?? null, 40) ?: Str::limit($title, 24, '');
        $cta = $this->link($raw['cta'] ?? null);
        $screen = is_array($raw['screen'] ?? null) ? $raw['screen'] : [];

        return [
            'key' => $key,
            'badge' => $this->text($raw['badge'] ?? null, 60) ?: $key,
            'title' => $title,
            'description' => $this->text($raw['description'] ?? null, 400),
            'image' => $this->image($raw['image'] ?? null) ?? $fallbackImage,
            'from' => $this->color($raw['from'] ?? null, '#16a34a'),
            'to' => $this->color($raw['to'] ?? null, '#065f46'),
            'cta' => $cta,
            'cta2' => $this->link($raw['cta2'] ?? null),
            'screen' => [
                'app' => $this->text($screen['app'] ?? null, 30) ?: $key,
                'head' => $this->text($screen['head'] ?? null, 40),
                'chips' => collect($screen['chips'] ?? [])
                    ->map(fn ($chip) => $this->text($chip, 20))
                    ->filter()
                    ->take(self::MAX_CHIPS)
                    ->values()
                    ->all(),
                'rows' => collect($screen['rows'] ?? [])
                    ->map(fn ($row) => [
                        'title' => $this->text(is_array($row) ? ($row['title'] ?? null) : null, 40),
                        'meta' => $this->text(is_array($row) ? ($row['meta'] ?? null) : null, 50),
                        'price' => $this->text(is_array($row) ? ($row['price'] ?? null) : null, 16),
                    ])
                    ->filter(fn ($row) => $row['title'] !== '')
                    ->take(self::MAX_ROWS)
                    ->values()
                    ->all(),
                'cta' => $this->text($screen['cta'] ?? null, 24) ?: ($cta['label'] ?? ''),
            ],
        ];
    }

    private function text(mixed $value, int $max): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    /** Only hex colours: these end up in an inline style attribute. */
    private function color(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('~^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', trim($value))
            ? trim($value)
            : $fallback;
    }

    /** Local path under /public, or an http(s) URL. Any other scheme is refused. */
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
            return null; // protocol-relative, data:, javascript:, etc.
        }

        return asset(ltrim($path, '/'));
    }

    private function link(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $label = $this->text($value['label'] ?? null, 40);

        if ($label === '') {
            return null;
        }

        return ['label' => $label, 'url' => $this->url($value['url'] ?? null)];
    }

    /** /path, #anchor or http(s)://. Everything else becomes "#". */
    private function url(mixed $value): string
    {
        $url = is_string($value) ? trim($value) : '';

        return preg_match('~^(?:/(?!/)|#|https?://)~i', $url) ? $url : '#';
    }
}