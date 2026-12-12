<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class PremiumOrderNotification extends Notification
{
    public function __construct(
        public readonly string $orderNumber,
        public readonly string $serviceName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'orders',
            'title' => (string) config('premium.copy.notification.placed_title'),
            'body' => __((string) config('premium.copy.notification.placed_body'), [
                'number' => $this->orderNumber,
                'service' => $this->serviceName,
            ]),
            'route' => 'premium',
            'parameters' => ['tab' => 'orders'],
        ];
    }
}
