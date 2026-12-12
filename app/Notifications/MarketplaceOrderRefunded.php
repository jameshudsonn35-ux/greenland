<?php

namespace App\Notifications;

use App\Support\Marketplace\MoneyFormatter;
use Illuminate\Notifications\Notification;

final class MarketplaceOrderRefunded extends Notification
{
    public function __construct(
        public readonly string $orderUuid,
        public readonly string $orderNumber,
        public readonly string $amount,
        public readonly string $currency,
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
            'title' => __('Order canceled and refunded'),
            'body' => __('Order :order was canceled. :amount has been refunded to your wallet balance.', [
                'order' => $this->orderNumber,
                'amount' => MoneyFormatter::format($this->amount, $this->currency),
            ]),
            'route' => 'marketplace.order.show',
            'parameters' => ['uuid' => $this->orderUuid],
        ];
    }
}
