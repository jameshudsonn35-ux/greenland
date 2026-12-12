<?php

namespace App\Notifications;

use App\Models\Deposit;
use App\Models\User;
use App\Support\Deposits\DepositPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

final class DepositNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private bool $mailOnly = false;

    private function __construct(
        public readonly string $event,
        public readonly string $uuid,
        public readonly string $reference,
        public readonly string $title,
        public readonly string $body,
    ) {
        $this->afterCommit();
    }

    public static function confirmed(Deposit $d): self
    {
        $amount = DepositPresenter::walletCredit($d);

        return new self('confirmed', $d->uuid, (string) $d->provider_reference, __('Deposit received'), __(':amount was added to your wallet.', ['amount' => $amount]));
    }

    public static function failed(Deposit $d): self
    {
        return new self('failed', $d->uuid, (string) $d->provider_reference, __('Deposit failed'), __('Your payment was not completed, so nothing was added to your wallet. You were not charged for a failed payment.'));
    }

    public static function refunded(Deposit $d): self
    {
        return new self('refunded', $d->uuid, (string) $d->provider_reference, __('Deposit refunded'), __('This deposit has been marked as refunded. Check with your payment provider for refund timing.'));
    }

    public static function expired(Deposit $d): self
    {
        return new self('expired', $d->uuid, (string) $d->provider_reference, __('Deposit expired'), __('We did not receive your payment in time. If you already paid, it will still be added once the payment provider confirms it.'));
    }

    public static function review(Deposit $d): self
    {
        return new self('review', $d->uuid, (string) $d->provider_reference, __('We are reviewing your deposit'), __('We received a payment that needs a quick check by our team. Your money is safe and you do not need to pay again.'));
    }

    public static function sendForStatusChange(Deposit $deposit, string $event): void
    {
        try {
            $deposit->loadMissing('user');
            $user = $deposit->user;

            if (! $user instanceof User) {
                return;
            }

            $notification = match ($event) {
                'confirmed' => self::confirmed($deposit),
                'failed' => self::failed($deposit),
                'expired' => self::expired($deposit),
                'under_review' => self::review($deposit),
                'refunded' => self::refunded($deposit),
                default => null,
            };

            if ($notification === null) {
                return;
            }

            $user->notifyNow($notification, ['database']);
            $user->notify($notification->mailOnly());
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function mailOnly(): self
    {
        $notification = clone $this;
        $notification->mailOnly = true;

        return $notification;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $mail = in_array($this->event, ['confirmed', 'failed', 'review', 'refunded'], true)
            && setting_bool('notifications.email_enabled', true) && setting_bool('mail.transactional_enabled', true)
            && filled($notifiable->email ?? null);

        if ($this->mailOnly) {
            return $mail ? ['mail'] : [];
        }

        return $mail ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event, 'category' => 'wallet', 'icon' => 'arrow-down-left',
            'title' => $this->title, 'body' => $this->body, 'reference' => $this->reference,
            'url' => route('wallet.deposit.show', ['deposit' => $this->uuid]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->line($this->body)
            ->line(__('Reference: :ref', ['ref' => $this->reference]))
            ->action(__('View deposit'), route('wallet.deposit.show', ['deposit' => $this->uuid]));
    }
}
