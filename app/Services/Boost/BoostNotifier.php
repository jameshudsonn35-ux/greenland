<?php

namespace App\Services\Boost;

use App\Models\User;
use App\Notifications\BoostOrderNotification;
use Throwable;

final class BoostNotifier
{
    public static function send(int $userId, string $event, string $number, string $title, string $body): void
    {
        try {
            User::query()->find($userId)?->notify(new BoostOrderNotification($event, $number, $title, $body));
        } catch (Throwable $e) {
            report($e);
        }
    }
}