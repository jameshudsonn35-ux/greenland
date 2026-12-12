<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class BoostOrderNotification extends Notification
{
    public function __construct(
        public readonly string $event,
        public readonly string $number,
        public readonly string $title,
        public readonly string $body,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event, 'category' => 'orders', 'icon' => 'rocket-launch',
            'title' => $this->title, 'body' => $this->body, 'order_number' => $this->number,
            'url' => route('boost.orders.show', ['number' => $this->number]),
        ];
    }
}