<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class P2pOrderNotification extends Notification
{
    public function __construct(
        public readonly string $reference,
        public readonly string $title,
        public readonly string $body,
        public readonly string $route = 'p2p.order',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'order',
            'title' => $this->title,
            'body' => $this->body,
            'route' => $this->route,
            'parameters' => ['reference' => $this->reference],
        ];
    }
}
