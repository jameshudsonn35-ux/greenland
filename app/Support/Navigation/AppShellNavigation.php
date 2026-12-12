<?php

namespace App\Support\Navigation;

use Illuminate\Support\Str;

final class AppShellNavigation
{
    /**
     * @return list<array{title: string, description: string, icon: string, active: bool, items: list<array<string, mixed>>}>
     */
    public function groups(string $workspace): array
    {
        $configuredGroups = config("greenland.app_shell.navigation.{$workspace}", []);

        if (! is_array($configuredGroups)) {
            return [];
        }

        return array_values(array_map(function (array $group): array {
            $items = array_values(array_filter($group['items'] ?? [], 'is_array'));

            $mappedItems = array_map(fn (array $item): array => $this->item($item), $items);

            return [
                'title' => (string) ($group['title'] ?? ''),
                'description' => (string) ($group['description'] ?? ''),
                'icon' => (string) ($group['icon'] ?? 'layout-dashboard'),
                'active' => collect($mappedItems)->contains(fn (array $item): bool => $item['active']),
                'items' => $mappedItems,
            ];
        }, array_filter($configuredGroups, 'is_array')));
    }

    /**
     * @return list<array{workspace: string, group: string, label: string, description: string, icon: string, url: string, terms: string}>
     */
    public function searchItems(bool $includeBusiness): array
    {
        $items = [];
        $workspaces = $includeBusiness ? ['personal', 'business'] : ['personal'];

        foreach ($workspaces as $workspace) {
            $workspaceLabel = (string) config("greenland.app_shell.workspaces.{$workspace}.label", Str::headline($workspace));

            foreach ($this->groups($workspace) as $group) {
                foreach ($group['items'] as $item) {
                    if (! $item['available']) {
                        continue;
                    }

                    $items[] = [
                        'workspace' => $workspaceLabel,
                        'group' => $group['title'],
                        'label' => $item['label'],
                        'description' => $item['description'],
                        'icon' => $item['icon'],
                        'url' => $item['url'],
                        'terms' => Str::lower(implode(' ', [
                            $workspaceLabel,
                            $group['title'],
                            $item['label'],
                            $item['description'],
                        ])),
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function item(array $item): array
    {
        $route = trim((string) ($item['route'] ?? ''));
        $parameters = is_array($item['parameters'] ?? null) ? $item['parameters'] : [];
        $url = $route !== '' ? saferoute($route, $parameters) : '#';
        $available = $url !== '#' && ! (bool) ($item['coming_soon'] ?? false);
        $activeRoutes = $item['active_routes'] ?? [$route];
        $activeRoutes = is_array($activeRoutes) ? $activeRoutes : [$activeRoutes];
        $active = collect($activeRoutes)
            ->filter(fn (mixed $pattern): bool => is_string($pattern) && $pattern !== '')
            ->contains(fn (string $pattern): bool => request()->routeIs($pattern));

        return [
            'label' => (string) ($item['label'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'icon' => (string) ($item['icon'] ?? 'circle'),
            'route' => $route,
            'url' => $url,
            'available' => $available,
            'coming_soon' => ! $available,
            'active' => $active,
            'badge' => isset($item['badge']) ? (string) $item['badge'] : null,
        ];
    }
}
