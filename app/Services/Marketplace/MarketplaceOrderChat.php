<?php

namespace App\Services\Marketplace;

use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\User;
use App\Notifications\MarketplaceOrderMessageReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarketplaceOrderChat
{
    public function send(User $sender, Order $order, string $body): OrderMessage
    {
        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => __('Write a message before sending.'),
            ]);
        }

        return DB::transaction(function () use ($sender, $order, $body): OrderMessage {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->where(fn (Builder $participants): Builder => $participants
                    ->where('buyer_id', $sender->getKey())
                    ->orWhere('seller_id', $sender->getKey()))
                ->lockForUpdate()
                ->firstOrFail();
            $isBuyer = (int) $lockedOrder->buyer_id === (int) $sender->getKey();
            $isSeller = (int) $lockedOrder->seller_id === (int) $sender->getKey();

            abort_unless(($isBuyer || $isSeller) && $this->canSendMessage($lockedOrder), 404);

            $recipientId = $isBuyer ? $lockedOrder->seller_id : $lockedOrder->buyer_id;
            $message = OrderMessage::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'sender_id' => $sender->getKey(),
                'sender_type' => $isBuyer ? OrderMessageSenderType::Buyer : OrderMessageSenderType::Seller,
                'body' => $body,
                'is_internal' => false,
            ]);

            User::query()->findOrFail($recipientId)->notify(new MarketplaceOrderMessageReceived(
                orderUuid: $lockedOrder->uuid,
                orderNumber: $lockedOrder->order_number,
                senderName: $sender->name,
            ));

            return $message;
        }, attempts: 3);
    }

    private function canSendMessage(Order $order): bool
    {
        return $order->seller_id !== null
            && $order->status !== OrderStatus::PendingPayment
            && ! $order->status->isTerminal();
    }
}
