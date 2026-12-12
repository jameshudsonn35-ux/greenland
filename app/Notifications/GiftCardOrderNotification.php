<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class GiftCardOrderNotification extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $title,
        public readonly string $body,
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
            'route' => 'giftcards.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
