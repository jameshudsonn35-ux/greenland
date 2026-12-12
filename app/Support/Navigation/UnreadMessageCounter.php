<?php

namespace App\Support\Navigation;

use App\Models\MarketplaceMessage;
use App\Models\OrderMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class UnreadMessageCounter
{
    public function countFor(User $user): int
    {
        $marketplaceMessages = MarketplaceMessage::query()
            ->whereHas('conversation', function (Builder $conversation) use ($user): void {
                $conversation
                    ->where('status', 'active')
                    ->where(function (Builder $participants) use ($user): void {
                        $participants->where('buyer_id', $user->getKey())
                            ->orWhere('seller_id', $user->getKey());
                    });
            })
            ->where(self::marketplaceUnreadConstraint($user))
            ->count();

        $orderMessages = OrderMessage::query()
            ->whereHas('order', function (Builder $order) use ($user): void {
                $order->where(function (Builder $participants) use ($user): void {
                    $participants->where('buyer_id', $user->getKey())
                        ->orWhere('seller_id', $user->getKey());
                });
            })
            ->where(self::orderUnreadConstraint($user))
            ->count();

        return $marketplaceMessages + $orderMessages;
    }

    public static function marketplaceUnreadConstraint(User $user): \Closure
    {
        return static function (Builder $messages) use ($user): void {
            $messages
                ->whereNull('deleted_at')
                ->where(function (Builder $incoming) use ($user): void {
                    $incoming->whereNull('sender_id')
                        ->orWhere('sender_id', '!=', $user->getKey());
                })
                ->whereNotExists(function (QueryBuilder $reads) use ($user): void {
                    $reads->selectRaw('1')
                        ->from('marketplace_conversation_reads')
                        ->whereColumn('marketplace_conversation_reads.conversation_id', 'marketplace_messages.conversation_id')
                        ->where('marketplace_conversation_reads.user_id', $user->getKey())
                        ->whereColumn('marketplace_conversation_reads.last_read_message_id', '>=', 'marketplace_messages.id');
                });
        };
    }

    public static function orderUnreadConstraint(User $user): \Closure
    {
        return static function (Builder $messages) use ($user): void {
            $messages
                ->whereNull('deleted_at')
                ->where('is_internal', false)
                ->where(function (Builder $incoming) use ($user): void {
                    $incoming->whereNull('sender_id')
                        ->orWhere('sender_id', '!=', $user->getKey());
                })
                ->whereNotExists(function (QueryBuilder $reads) use ($user): void {
                    $reads->selectRaw('1')
                        ->from('order_message_reads')
                        ->whereColumn('order_message_reads.order_id', 'order_messages.order_id')
                        ->where('order_message_reads.user_id', $user->getKey())
                        ->whereColumn('order_message_reads.last_read_message_id', '>=', 'order_messages.id');
                });
        };
    }
}
