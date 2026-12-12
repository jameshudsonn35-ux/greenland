<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Support\Cms\Concerns\SanitizesContent;

/**
 * Resolves the "How it works" section: database first, config defaults as the fallback.
 */
class HowItWorksContent
{
    use SanitizesContent;

    /** Allowlisted artwork keys: each maps to resources/views/components/home/how/art/{key}.blade.php */
    public const ART = ['signup', 'wallet', 'seller', 'hold', 'delivery', 'confirm'];

    private const MAX_STEPS = 8;

    /**
     * @return array{source:string,title:string,subtitle:string,disclaimer:string,cta:?array,steps:array<int,array<string,mixed>>}
     */
    public function resolve(string $pageSlug = 'home'): array
    {
        $fromDatabase = rescue(fn () => $this->fromDatabase($pageSlug), null, app()->isProduction());

        if ($fromDatabase !== null && $fromDatabase['steps'] !== []) {
            return $fromDatabase;
        }

        $config = (array) config('greenland.home.how', []);

        return $this->build($config, (array) ($config['steps'] ?? []), 'config');
    }

    private function fromDatabase(string $pageSlug): ?array
    {
        $section = PageSection::query()
            ->where('key', 'how-it-works')
            ->where('is_active', true)
            ->whereHas('page', fn ($query) => $query->where('slug', $pageSlug))
            ->with('activeItems')
            ->first();

        if (! $section) {
            return null;
        }

        $settings = array_merge($section->data ?? [], [
            'title' => $section->title,
            'subtitle' => $section->subtitle,
        ]);

        $steps = $section->activeItems->map(function ($item) {
            $data = $item->data ?? [];

            return [
                'who' => $data['who'] ?? null,
                'highlight' => $data['highlight'] ?? false,
                'tone' => $item->color,
                'art' => $data['art'] ?? null,
                'title' => $item->title,
                'text' => $item->subtitle,
            ];
        })->all();

        return $this->build($settings, $steps, 'database');
    }

    private function build(array $settings, array $rawSteps, string $source): array
    {
        $defaults = (array) config('greenland.home.how', []);

        $steps = collect($rawSteps)
            ->map(fn ($raw) => $this->step(is_array($raw) ? $raw : []))
            ->filter()
            ->take(self::MAX_STEPS)
            ->values()
            ->all();

        // Database sections without a "cta" key inherit the default; an explicit null removes it.
        $ctaRaw = array_key_exists('cta', $settings) ? $settings['cta'] : ($defaults['cta'] ?? null);
        $ctaTitle = is_array($ctaRaw) ? $this->text($ctaRaw['title'] ?? null, 100) : '';

        return [
            'source' => $source,
            'title' => $this->text($settings['title'] ?? null, 140) ?: ($defaults['title'] ?? ''),
            'subtitle' => $this->text($settings['subtitle'] ?? null, 200) ?: ($defaults['subtitle'] ?? ''),
            'disclaimer' => $this->text($settings['disclaimer'] ?? null, 200) ?: ($defaults['disclaimer'] ?? ''),
            'cta' => $ctaTitle === '' ? null : [
                'title' => $ctaTitle,
                'text' => $this->text($ctaRaw['text'] ?? null, 160),
                'primary' => $this->link($ctaRaw['primary'] ?? null),
                'secondary' => $this->link($ctaRaw['secondary'] ?? null),
            ],
            'steps' => $steps,
        ];
    }

    private function step(array $raw): ?array
    {
        $title = $this->text($raw['title'] ?? null, 100);

        if ($title === '') {
            return null;
        }

        $art = $raw['art'] ?? null;

        return [
            'who' => $this->text($raw['who'] ?? null, 24),
            'highlight' => filter_var($raw['highlight'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tone' => $this->color($raw['tone'] ?? null, '#0f3d2a'),
            'art' => is_string($art) && in_array($art, self::ART, true) ? $art : null,
            'title' => $title,
            'text' => $this->text($raw['text'] ?? null, 200),
        ];
    }
}
