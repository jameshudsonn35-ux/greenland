<?php

namespace App\Notifications;

use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

final class WithdrawalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private const MAIL = ['account_added', 'account_removed', 'rejected', 'paid', 'failed'];

    private function __construct(
        public readonly string $event,
        public readonly ?string $uuid,
        public readonly string $title,
        public readonly string $body,
    ) {
        $this->afterCommit();
    }

    public static function forWithdrawal(string $event, object $w): self
    {
        $amount = MoneyFormatter::format(MoneyMath::normalize((string) $w->requested_amount), (string) $w->currency_code);
        $net = MoneyFormatter::format(MoneyMath::normalize((string) $w->net_amount), (string) $w->currency_code);

        [$title, $body] = match ($event) {
            'requested' => [__('Withdrawal requested'), __('Your withdrawal of :amount was received. You will receive :net.', ['amount' => $amount, 'net' => $net])],
            'review' => [__('Withdrawal under review'), __('Your withdrawal of :amount is being reviewed for your security. We will let you know the outcome. You can cancel it while it is in review.', ['amount' => $amount])],
            'approved' => [__('Withdrawal approved'), __('Your withdrawal of :amount was approved and is being processed.', ['amount' => $amount])],
            'rejected' => [__('Withdrawal declined'), __('We could not approve your withdrawal of :amount. The money was returned to your wallet.', ['amount' => $amount])],
            'canceled' => [__('Withdrawal canceled'), __(':amount was returned to your wallet.', ['amount' => $amount])],
            'paid' => [__('Withdrawal sent'), __(':net was sent to your payout account.', ['net' => $net])],
            'failed' => [__('Withdrawal failed'), __('Your withdrawal of :amount could not be completed. The money was returned to your wallet.', ['amount' => $amount])],
            default => [__('Withdrawal update'), ''],
        };

        return new self($event, (string) $w->uuid, $title, $body);
    }

    public static function account(string $event, string $masked): self
    {
        return match ($event) {
            'account_added' => new self($event, null, __('Payout account added'), __('A new payout account (:a) was added. It can be used after verification and a short security wait. If this was not you, change your password now and contact support.', ['a' => $masked])),
            default => new self($event, null, __('Payout account removed'), __('The payout account :a was removed. If this was not you, change your password now and contact support.', ['a' => $masked])),
        };
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $mail = in_array($this->event, self::MAIL, true)
            && setting_bool('notifications.email_enabled', true) && setting_bool('mail.transactional_enabled', true)
            && filled($notifiable->email ?? null);

        return $mail ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, string|null> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event, 'category' => 'wallet', 'icon' => 'arrow-up-right',
            'title' => $this->title, 'body' => $this->body, 'url' => $this->url(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title)->line($this->body)->action(__('Open your wallet'), $this->url());
    }

    private function url(): string
    {
        if ($this->uuid !== null && Route::has('wallet.withdraw.show')) {
            return route('wallet.withdraw.show', ['withdrawal' => $this->uuid]);
        }

        return Route::has('wallet.withdraw.index') ? route('wallet.withdraw.index') : url('/');
    }
}