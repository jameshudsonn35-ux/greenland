<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Security notice. Always sent (it is not a marketing message). Needs a queue worker, or QUEUE_CONNECTION=sync locally. */
class AccountTemporarilyLocked extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Carbon $until)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('Your Greenland account was temporarily locked'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('We temporarily locked sign-ins to your account after several failed attempts.'))
            ->line(__('It unlocks automatically at :time (UTC).', ['time' => $this->until->copy()->utc()->format('H:i, d M Y')]))
            ->line(__('If this was you, wait and try again, or reset your password to unlock it right away. If it was not you, reset your password now and turn on two-factor authentication.'))
            ->action(__('Reset my password'), route('password.request'))
            ->line(__('Greenland staff will never ask for your password or verification codes.'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'security',
            'title'    => __('Account temporarily locked'),
            'body'     => __('Sign-ins were paused after repeated failed attempts.'),
            'until'    => $this->until->toIso8601String(),
        ];
    }
}