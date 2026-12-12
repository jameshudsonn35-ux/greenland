<?php

namespace App\Services\P2p;

use App\Enums\OrderMessageSenderType;
use App\Exceptions\P2pTradeException;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\OrderMessageRead;
use App\Models\P2pOrder;
use App\Models\User;
use App\Notifications\P2pOrderNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class P2pOrderChat
{
    /**
     * @return Collection<int, OrderMessage>
     */
    public function messages(User $participant, string $reference): Collection
    {
        $p2pOrder = $this->participantOrder($participant, $reference);

        return OrderMessage::query()
            ->where('order_id', $p2pOrder->order_id)
            ->where('is_internal', false)
            ->whereNull('deleted_at')
            ->with('sender:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function markRead(User $participant, string $reference): void
    {
        $p2pOrder = $this->participantOrder($participant, $reference);
        $latestPublicMessageId = OrderMessage::query()
            ->where('order_id', $p2pOrder->order_id)
            ->where('is_internal', false)
            ->whereNull('deleted_at')
            ->latest('id')
            ->value('id');
        $read = OrderMessageRead::query()
            ->where('order_id', $p2pOrder->order_id)
            ->where('user_id', $participant->getKey())
            ->first();

        if ($read !== null && (string) $read->last_read_message_id === (string) $latestPublicMessageId) {
            return;
        }

        OrderMessageRead::query()->updateOrCreate(
            [
                'order_id' => $p2pOrder->order_id,
                'user_id' => $participant->getKey(),
            ],
            [
                'last_read_message_id' => $latestPublicMessageId,
                'last_read_at' => now(),
            ],
        );
    }

    public function send(User $participant, string $reference, string $body): OrderMessage
    {
        $body = trim($body);

        if ($body === '' || mb_strlen($body) > 4000) {
            throw ValidationException::withMessages([
                'messageBody' => __('Enter a message of up to 4,000 characters.'),
            ]);
        }

        return DB::transaction(function () use ($participant, $reference, $body): OrderMessage {
            $p2pOrder = $this->participantOrder($participant, $reference, lock: true);

            if ($p2pOrder->status->isTerminal()) {
                throw P2pTradeException::invalidState();
            }

            $order = Order::query()->lockForUpdate()->findOrFail($p2pOrder->order_id);
            $isBuyer = (int) $p2pOrder->buyer_id === (int) $participant->getKey();
            $recipientId = $isBuyer ? (int) $p2pOrder->merchant_id : (int) $p2pOrder->buyer_id;
            $recipient = User::query()->findOrFail($recipientId);
            $message = OrderMessage::query()->create([
                'order_id' => $order->getKey(),
                'sender_id' => $participant->getKey(),
                'sender_type' => $isBuyer ? OrderMessageSenderType::Buyer : OrderMessageSenderType::Seller,
                'body' => $body,
                'is_internal' => false,
            ]);

            $recipient->notify(new P2pOrderNotification(
                reference: $p2pOrder->reference,
                title: __('New P2P order message'),
                body: __('A participant sent a message about order :reference.', ['reference' => $p2pOrder->reference]),
                route: $isBuyer ? 'merchant.p2p.order' : 'p2p.order',
            ));

            return $message;
        }, attempts: 3);
    }

    private function participantOrder(User $participant, string $reference, bool $lock = false): P2pOrder
    {
        $query = P2pOrder::query()
            ->where('reference', $reference)
            ->whereNotNull('order_id')
            ->where(fn ($orders) => $orders
                ->where('buyer_id', $participant->getKey())
                ->orWhere('merchant_id', $participant->getKey()));

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }
}
