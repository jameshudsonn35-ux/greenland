<?php

namespace App\Support\Cms;

use App\Models\PageSection;
use App\Models\PageSectionItem;

class ActionsContent
{
    private const MAX_ACTIONS = 5;

    private const SUPPORTED_SCENES = ['social', 'numbers', 'esim', 'gift', 'websites'];

    /**
     * @return array{
     *     source:string,
     *     title:string,
     *     description:string,
     *     interval:int,
     *     actions:array<int,array{
     *         scene:string,
     *         label:string,
     *         tone:string,
     *         title:string,
     *         meta:string,
     *         text:string,
     *         cta:?array{label:string,url:string}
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

        if ($fromDatabase !== null && $fromDatabase['actions'] !== []) {
            return $fromDatabase;
        }

        $config = (array) config('greenland.home.actions', []);

        return $this->build($config, (array) ($config['actions'] ?? []), 'config');
    }

    private function fromDatabase(string $pageSlug): ?array
    {
        $section = PageSection::query()
            ->where('key', 'actions')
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

                if (($data['type'] ?? null) !== 'action') {
                    return null;
                }

                return [
                    'scene' => $data['scene'] ?? null,
                    'label' => $data['label'] ?? null,
                    'tone' => $item->color,
                    'title' => $item->title,
                    'meta' => $data['meta'] ?? null,
                    'text' => $item->subtitle,
                    'cta' => $data['cta'] ?? null,
                ];
            })
            ->filter()
            ->values();

        $settings = (array) ($section->data ?? []);
        $settings['title'] = $section->title;
        $settings['description'] = $section->subtitle;

        return $this->build($settings, $items->all(), 'database');
    }

    /**
     * @param  array<int,mixed>  $rawActions
     * @return array{
     *     source:string,
     *     title:string,
     *     description:string,
     *     interval:int,
     *     actions:array<int,array{
     *         scene:string,
     *         label:string,
     *         tone:string,
     *         title:string,
     *         meta:string,
     *         text:string,
     *         cta:?array{label:string,url:string}
     *     }>
     * }
     */
    private function build(array $settings, array $rawActions, string $source): array
    {
        $defaults = (array) config('greenland.home.actions', []);

        $actions = collect($rawActions)
            ->map(fn (mixed $action): ?array => $this->action(is_array($action) ? $action : []))
            ->filter()
            ->take(self::MAX_ACTIONS)
            ->values()
            ->all();

        return [
            'source' => $source,
            'title' => $this->text($settings['title'] ?? null, 160)
                ?: $this->text($defaults['title'] ?? null, 160),
            'description' => $this->text($settings['description'] ?? null, 400)
                ?: $this->text($defaults['description'] ?? null, 400),
            'interval' => max(3000, min(20000, (int) ($settings['interval'] ?? $defaults['interval'] ?? 7000))),
            'actions' => $actions,
        ];
    }

    /**
     * @return array{
     *     scene:string,
     *     label:string,
     *     tone:string,
     *     title:string,
     *     meta:string,
     *     text:string,
     *     cta:?array{label:string,url:string}
     * }|null
     */
    private function action(array $raw): ?array
    {
        $scene = $this->text($raw['scene'] ?? null, 20);
        $label = $this->text($raw['label'] ?? null, 60);
        $title = $this->text($raw['title'] ?? null, 100);

        if (! in_array($scene, self::SUPPORTED_SCENES, true) || $label === '' || $title === '') {
            return null;
        }

        return [
            'scene' => $scene,
            'label' => $label,
            'tone' => $this->color($raw['tone'] ?? null, '#0f3d2a'),
            'title' => $title,
            'meta' => $this->text($raw['meta'] ?? null, 60),
            'text' => $this->text($raw['text'] ?? null, 400),
            'cta' => $this->link($raw['cta'] ?? null),
        ];
    }

    private function text(mixed $value, int $max): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    private function color(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('~^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', trim($value))
            ? trim($value)
            : $fallback;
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
