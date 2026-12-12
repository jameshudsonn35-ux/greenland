<?php

namespace App\Services\Notifications;

use App\Enums\NotificationCategory;

/**
 * Maps a notification class (the notifications.type column) to a UI category using
 * config('greenland.notifications.types'). Filtering by type works on every database,
 * unlike JSON-path queries on the text "data" column.
 */
final class NotificationCatalog
{
    /** @var array<string, NotificationCategory>|null */
    private ?array $map = null;

    public function categoryOf(string $type): NotificationCategory
    {
        return $this->map()[ltrim($type, '\\')] ?? NotificationCategory::General;
    }

    /** @return list<string> */
    public function typesFor(NotificationCategory $category): array
    {
        $types = (array) config('greenland.notifications.types.'.$category->value, []);

        return array_values(array_map(
            fn (string $type) => ltrim($type, '\\'),
            array_filter($types, 'is_string'),
        ));
    }

    /** @return array<string, NotificationCategory> */
    private function map(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }

        $map = [];

        foreach (NotificationCategory::filterable() as $category) {
            foreach ($this->typesFor($category) as $type) {
                $map[$type] = $category;
            }
        }

        return $this->map = $map;
    }
}