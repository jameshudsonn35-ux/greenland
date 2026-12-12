<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class MarketplaceOrderMessageReceived extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $orderNumber,
        public readonly string $senderName,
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
            'category' => 'message',
            'title' => __('New order message'),
            'body' => __(':sender sent a message about order :order.', [
                'sender' => $this->senderName,
                'order' => $this->orderNumber,
            ]),
            'route' => 'marketplace.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
