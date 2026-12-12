<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class MarketplaceOrderCanceledByBuyer extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $orderNumber,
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
            'title' => __('Order canceled by buyer'),
            'body' => __('The buyer canceled order :order before fulfillment. No delivery is needed.', [
                'order' => $this->orderNumber,
            ]),
            'route' => 'marketplace.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
