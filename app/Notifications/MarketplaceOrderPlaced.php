<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class MarketplaceOrderPlaced extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $orderNumber,
        public readonly string $listingTitle,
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
            'title' => __('New marketplace order'),
            'body' => __('A buyer placed order :order for :listing. Open it to reply and share delivery details.', [
                'order' => $this->orderNumber,
                'listing' => $this->listingTitle,
            ]),
            'route' => 'marketplace.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
