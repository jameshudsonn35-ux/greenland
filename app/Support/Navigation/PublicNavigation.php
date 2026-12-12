<?php

namespace App\Support\Navigation;

use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Turns config('greenland.public_header') into render-ready data for the public header.
 * Nothing from config reaches CSS or a URL unchecked: tones map to design-token variables,
 * icon names are slug-validated, and only safe URL schemes are accepted.
 */
final class PublicNavigation
{
    private const TONES = [
        'primary' => 'var(--primary)',
        'success' => 'var(--success)',
        'info' => 'var(--info)',
        'warning' => 'var(--warning)',
        'danger' => 'var(--danger)',
        'purple' => 'var(--chart-3)',
        'pink' => 'var(--chart-5)',
        'muted' => 'var(--muted)',
    ];

    /** @return array<string, mixed> */
    public function header(?string $current = null): array
    {
        $config = (array) config('greenland.public_header', []);
        $menus = $this->menus((array) ($config['menus'] ?? []));
        $nav = $this->nav((array) ($config['nav'] ?? []), $menus, $current);

        return [
            'name' => (string) config('app.name', 'Greenland'),
            'home_url' => Route::has('home') ? route('home') : url('/'),
            'announcement' => $this->announcement((array) ($config['announcement'] ?? [])),
            'nav' => $nav,
            'search' => $this->search($nav, (array) ($config['search'] ?? [])),
            'auth' => $this->auth(),
        ];
    }

    /**
     * @param  array<int, mixed>  $entries
     * @param  array<string, array<string, mixed>>  $menus
     * @return list<array<string, mixed>>
     */
    private function nav(array $entries, array $menus, ?string $current): array
    {
        $nav = [];

        foreach ($entries as $entry) {
            $entry = (array) $entry;

            if (! ($entry['enabled'] ?? true)) {
                continue;
            }

            $label = trim((string) ($entry['label'] ?? ''));
            $id = Str::slug((string) ($entry['id'] ?? $label));
            $type = in_array($entry['type'] ?? 'link', ['link', 'menu', 'mega'], true) ? $entry['type'] ?? 'link' : 'link';

            if ($label === '' || $id === '') {
                continue;
            }

            $active = $current !== null ? $current === $id : $this->matches((array) ($entry['match'] ?? []));
            $badge = isset($entry['badge']) && $entry['badge'] !== '' ? (string) $entry['badge'] : null;

            if ($type === 'link') {
                $url = $this->url($entry);

                if ($url === null) {
                    continue; // a link that goes nowhere is hidden
                }

                $nav[] = compact('id', 'label', 'type', 'url', 'badge', 'active') + ['menu' => null];

                continue;
            }

            $menu = $menus[(string) ($entry['menu'] ?? $id)] ?? null;

            if ($menu === null || $menu['items'] === []) {
                continue; // an empty menu is hidden
            }

            $nav[] = ['id' => $id, 'label' => $label, 'type' => $type, 'url' => null, 'badge' => $badge, 'active' => $active, 'menu' => $menu];
        }

        return $nav;
    }

    /**
     * @param  array<string, mixed>  $menus
     * @return array<string, array<string, mixed>>
     */
    private function menus(array $menus): array
    {
        $built = [];

        foreach ($menus as $key => $menu) {
            $menu = (array) $menu;

            $built[(string) $key] = [
                'label' => (string) ($menu['label'] ?? Str::headline((string) $key)),
                'items' => $this->items((array) ($menu['items'] ?? [])),
                'footer_intro' => (string) ($menu['footer_intro'] ?? ''),
                'footer' => $this->links((array) ($menu['footer'] ?? [])),
                'feature' => $this->feature((array) ($menu['feature'] ?? [])),
                'cta' => $this->cta((array) ($menu['cta'] ?? [])),
            ];
        }

        return $built;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array<string, mixed>>
     */
    private function items(array $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $item = (array) $item;
            $label = trim((string) ($item['label'] ?? ''));

            if ($label === '' || ! ($item['enabled'] ?? true)) {
                continue;
            }

            $soon = (bool) ($item['soon'] ?? false);
            $url = $this->url($item);

            if ($url === null && ! $soon) {
                continue;
            }

            $result[] = [
                'label' => $label,
                'description' => (string) ($item['description'] ?? ''),
                'url' => $soon ? null : $url,
                'icon' => $this->icon($item['icon'] ?? null),
                'tone' => $this->tone($item['tone'] ?? null),
                'soon' => $soon,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, mixed>  $links
     * @return list<array{label: string, url: string}>
     */
    private function links(array $links): array
    {
        $result = [];

        foreach ($links as $link) {
            $link = (array) $link;
            $url = $this->url($link);
            $label = trim((string) ($link['label'] ?? ''));

            if ($url !== null && $label !== '') {
                $result[] = ['label' => $label, 'url' => $url];
            }
        }

        return $result;
    }

    /** @return array<string, string>|null */
    private function feature(array $feature): ?array
    {
        $url = $this->url($feature);
        $title = trim((string) ($feature['title'] ?? ''));

        if (! ($feature['enabled'] ?? false) || $url === null || $title === '') {
            return null;
        }

        return [
            'chip' => (string) ($feature['chip'] ?? ''),
            'icon' => $this->icon($feature['icon'] ?? null),
            'title' => $title,
            'body' => (string) ($feature['body'] ?? ''),
            'cta_label' => (string) ($feature['cta_label'] ?? 'Learn more'),
            'url' => $url,
        ];
    }

    /** @return array<string, string>|null */
    private function cta(array $cta): ?array
    {
        $url = $this->url($cta);
        $label = trim((string) ($cta['label'] ?? ''));

        return $url !== null && $label !== ''
            ? ['text' => (string) ($cta['text'] ?? ''), 'label' => $label, 'url' => $url]
            : null;
    }

    /** @return array<string, mixed>|null */
    private function announcement(array $announcement): ?array
    {
        $message = trim((string) ($announcement['message'] ?? ''));

        if (! ($announcement['enabled'] ?? false) || $message === '') {
            return null;
        }

        $url = $this->url(['url' => $announcement['link_url'] ?? null, 'route' => $announcement['link_route'] ?? null]);
        $label = trim((string) ($announcement['link_label'] ?? ''));

        return [
            'id' => preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($announcement['id'] ?? 'default')) ?: 'default',
            'message' => $message,
            'link_label' => $url !== null && $label !== '' ? $label : null,
            'link_url' => $url !== null && $label !== '' ? $url : null,
            'dismissible' => (bool) ($announcement['dismissible'] ?? true),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nav
     * @return array<string, mixed>
     */
    private function search(array $nav, array $config): array
    {
        $empty = ['enabled' => false, 'groups' => [], 'terms' => [], 'urls' => []];

        if (! ($config['enabled'] ?? true)) {
            return $empty;
        }

        $groups = [];

        foreach ($nav as $entry) {
            if ($entry['menu'] === null) {
                continue;
            }

            $items = array_values(array_filter($entry['menu']['items'], fn (array $item) => $item['url'] !== null));

            if ($items !== []) {
                $groups[] = ['label' => $entry['menu']['label'], 'items' => $items, 'ids' => []];
            }
        }

        $pages = array_values(array_filter(
            $this->items((array) ($config['pages'] ?? [])),
            fn (array $item) => $item['url'] !== null
        ));

        if ($pages !== []) {
            $groups[] = ['label' => (string) ($config['pages_label'] ?? 'Pages'), 'items' => $pages, 'ids' => []];
        }

        $terms = [];
        $urls = [];
        $index = 0;

        foreach ($groups as $g => $group) {
            foreach ($group['items'] as $n => $item) {
                $groups[$g]['items'][$n]['idx'] = $index;
                $groups[$g]['ids'][] = $index;
                $terms[] = Str::lower($item['label'].' '.$item['description']);
                $urls[] = $item['url'];
                $index++;
            }
        }

        return $groups === [] ? $empty : ['enabled' => true, 'groups' => $groups, 'terms' => $terms, 'urls' => $urls];
    }

    /** @return array<string, mixed> */
    private function auth(): array
    {
        $user = auth()->user();

        $initials = $user === null
            ? ''
            : Str::of((string) $user->name)->explode(' ')->filter()->take(2)->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))->implode('');

        return [
            'check' => $user !== null,
            'initials' => $initials !== '' ? $initials : 'U',
            'login_url' => Route::has('login') ? route('login') : null,
            'register_url' => Route::has('register') ? route('register') : null,
            'dashboard_url' => Route::has('dashboard') ? route('dashboard') : url('/dashboard'),
        ];
    }

    /** @param array<int, string> $patterns */
    private function matches(array $patterns): bool
    {
        return $patterns !== [] && request()->is(...$patterns);
    }

    /** A route name wins when it exists; otherwise a safe path or absolute URL. Anything else is refused. */
    private function url(array $item): ?string
    {
        $route = $item['route'] ?? null;

        if (is_string($route) && $route !== '' && Route::has($route)) {
            try {
                return route($route, (array) ($item['route_params'] ?? []));
            } catch (UrlGenerationException) {
                return null;
            }
        }

        $url = $item['url'] ?? null;

        if (! is_string($url) || $url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return url($url);
        }

        return preg_match('#^(https?://|mailto:|\#)#i', $url) === 1 ? $url : null;
    }

    private function icon(mixed $name): string
    {
        return is_string($name) && preg_match('/^[a-z0-9-]+$/', $name) === 1 ? $name : 'sparkles';
    }

    private function tone(mixed $name): string
    {
        return is_string($name) && isset(self::TONES[$name]) ? self::TONES[$name] : self::TONES['primary'];
    }
}