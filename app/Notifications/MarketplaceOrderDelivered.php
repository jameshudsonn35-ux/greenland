<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class MarketplaceOrderDelivered extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $orderNumber,
        public readonly string $sellerName,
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
            'title' => __('Order marked as delivered'),
            'body' => __(':seller marked order :order as delivered. Review it and confirm to release payment.', [
                'seller' => $this->sellerName,
                'order' => $this->orderNumber,
            ]),
            'route' => 'marketplace.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
