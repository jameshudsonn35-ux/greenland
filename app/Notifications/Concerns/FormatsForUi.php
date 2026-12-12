<?php

namespace App\Notifications\Concerns;

use Illuminate\Notifications\DatabaseNotification;

trait FormatsForUi
{
    public static function format(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $type = $data['type'] ?? class_basename($notification->type);

        $style = match (true) {
            str_contains($type, 'Deposit')    => ['icon' => 'arrow-down-to-line', 'bg' => 'bg-success/10',   'fg' => 'text-success'],
            str_contains($type, 'Withdraw')   => ['icon' => 'arrow-up-from-line', 'bg' => 'bg-danger/10',    'fg' => 'text-danger'],
            str_contains($type, 'Investment') => ['icon' => 'trending-up',        'bg' => 'bg-info/10',      'fg' => 'text-info'],
            str_contains($type, 'Trade')      => ['icon' => 'candlestick-chart',  'bg' => 'bg-purple-500/10','fg' => 'text-purple-500'],
            str_contains($type, 'Referral')   => ['icon' => 'users',              'bg' => 'bg-gold/15',      'fg' => 'text-[#9A7B2E] dark:text-gold'],
            str_contains($type, 'Security')   => ['icon' => 'shield-alert',       'bg' => 'bg-warning/15',   'fg' => 'text-warning'],
            str_contains($type, 'Support')    => ['icon' => 'message-circle',     'bg' => 'bg-primary/10',   'fg' => 'text-primary'],
            default                           => ['icon' => 'bell',               'bg' => 'bg-primary/10',   'fg' => 'text-primary'],
        };

        return [
            'id'         => $notification->id,
            'title'      => $data['title'] ?? __('Notification'),
            'body'       => $data['body'] ?? $data['message'] ?? '',
            'url'        => $data['url'] ?? route('notifications'),
            'icon'       => $style['icon'],
            'bg'         => $style['bg'],
            'fg'         => $style['fg'],
            'is_unread'  => $notification->read_at === null,
            'relative'   => $notification->created_at?->diffForHumans(short: true) ?? '',
        ];
    }
}