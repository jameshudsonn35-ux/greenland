<?php

namespace App\Services\Notifications\Data;

use App\Enums\NotificationCategory;
use Carbon\CarbonInterface;

final readonly class NotificationItem
{
    public function __construct(
        public string $id,
        public string $title,
        public string $body,
        public ?string $url,
        public NotificationCategory $category,
        public bool $unread,
        public CarbonInterface $at,
    ) {}
}