<?php

namespace App\Livewire\Messages;

use App\Enums\MarketplaceConversationStatus;
use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Enums\P2pOrderStatus;
use App\Exceptions\P2pTradeException;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\P2pOrder;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Marketplace\MarketplaceOrderChat;
use App\Services\P2p\P2pOrderChat;
use App\Support\Navigation\UnreadMessageCounter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Messages'])]
class Index extends Component
{
    private const FILTERS = ['all', 'unread', 'orders', 'archived'];

    #[Url(as: 'filter', except: 'all')]
    public string $filter = 'all';

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'thread', except: '')]
    public string $selected = '';

    public string $body = '';

    #[Locked]
    public int $messageLimit = 40;

    public function mount(?string $conversation = null): void
    {
        if ($conversation !== null) {
            $this->selected = 'c:'.$conversation;
        }

        $this->sanitizeFilters();
        $this->sanitizeSearch();

        if ($this->selected !== '') {
            $this->markSelectedRead();
        }
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, self::FILTERS, true) ? $filter : 'all';
    }

    public function updatedFilter(): void
    {
        $this->sanitizeFilters();
    }

    public function updatedSearch(): void
    {
        $this->sanitizeSearch();
    }

    public function setActive(string $threadKey): void
    {
        $this->selected = $threadKey;
        $user = $this->authenticatedUser();
        $active = $this->activeThread($user);
        $this->reset('body');
        $this->resetValidation();
        $this->messageLimit = 40;
        $this->markThreadRead($active, $user);
        $this->dispatch('chat-opened');
    }

    public function back(): void
    {
        $this->selected = '';
        $this->reset('body');
        $this->resetValidation();
    }

    public function loadEarlier(): void
    {
        $this->messageLimit = min(500, $this->messageLimit + 40);
    }

    public function refresh(): void
    {
        if ($this->selected !== '') {
            $this->markSelectedRead();
        }
    }

    public function send(MarketplaceOrderChat $orderChat, P2pOrderChat $p2pChat): void
    {
        $validated = $this->validate([
            'body' => ['required', 'string', 'max:4000'],
        ]);
        $body = trim($validated['body']);

        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => __('Write a message before sending.'),
            ]);
        }

        $user = $this->authenticatedUser();
        $active = $this->activeThread($user);
        abort_unless($active !== null, 404);

        if ($active['compose_reason'] !== null) {
            throw ValidationException::withMessages([
                'body' => $active['compose_reason'],
            ]);
        }

        if ($active['conversation_model'] instanceof MarketplaceConversation && $active['order_model'] === null) {
            $this->sendMarketplaceMessage($active['conversation_model'], $user, $body);
        } elseif ($active['p2p_order'] instanceof P2pOrder) {
            try {
                $p2pChat->send($user, $active['p2p_order']->reference, $body);
            } catch (P2pTradeException $exception) {
                $this->addError('body', $exception->getMessage());

                return;
            }
        } else {
            abort_unless($active['order_model'] instanceof Order, 404);
            $orderChat->send($user, $active['order_model'], $body);
        }

        $this->reset('body');
        $this->resetValidation();
        $this->markThreadRead($active, $user);
        $this->dispatch('message-sent');
    }

    public function toggleArchive(): void
    {
        $user = $this->authenticatedUser();
        $active = $this->activeThread($user);
        abort_unless($active !== null && $active['conversation_model'] instanceof MarketplaceConversation, 404);

        $conversation = $active['conversation_model'];

        DB::transaction(function () use ($conversation, $user): void {
            $lockedConversation = MarketplaceConversation::query()
                ->whereKey($conversation->getKey())
                ->where(fn (Builder $participants): Builder => $this->constrainConversationParticipants($participants, $user))
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedConversation->status !== MarketplaceConversationStatus::Blocked, 404);
            $lockedConversation->status = $lockedConversation->status === MarketplaceConversationStatus::Archived
                ? MarketplaceConversationStatus::Active
                : MarketplaceConversationStatus::Archived;
            $lockedConversation->save();
        }, attempts: 3);
        $this->back();
    }

    public function toggleBlock(): void
    {
        $user = $this->authenticatedUser();
        $active = $this->activeThread($user);
        abort_unless(
            $active !== null
                && $active['type'] === 'direct'
                && ! $active['archived']
                && $active['conversation_model'] instanceof MarketplaceConversation
                && $active['counterpart'] instanceof User,
            404,
        );

        DB::transaction(function () use ($active, $user): void {
            $conversation = MarketplaceConversation::query()
                ->whereKey($active['conversation_model']->getKey())
                ->where(fn (Builder $query): Builder => $this->constrainConversationParticipants($query, $user))
                ->lockForUpdate()
                ->firstOrFail();

            $block = UserBlock::query()
                ->where('blocker_id', $user->getKey())
                ->where('blocked_id', $active['counterpart']->getKey())
                ->lockForUpdate()
                ->first();

            if ($block !== null) {
                $block->delete();

                return;
            }

            UserBlock::query()->create([
                'blocker_id' => $user->getKey(),
                'blocked_id' => $active['counterpart']->getKey(),
            ]);
        }, attempts: 3);
    }

    public function render(): View
    {
        $this->sanitizeFilters();
        $this->sanitizeSearch();

        $user = $this->authenticatedUser();
        $marketplaceUnread = $this->marketplaceUnreadCounts($user);
        $orderUnread = $this->orderUnreadCounts($user);
        $active = $this->activeThread($user);

        return view('livewire.messages.index', [
            'list' => $this->threadList($user, $marketplaceUnread, $orderUnread),
            'active' => $active,
            'rows' => $this->activeMessageRows($active, $user),
            'more' => $this->hasEarlierMessages($active),
            'unread' => (int) $marketplaceUnread->sum() + (int) $orderUnread->sum(),
            'businessWorkspace' => $this->isBusinessWorkspace(),
        ]);
    }

    protected function isBusinessWorkspace(): bool
    {
        return false;
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function sanitizeFilters(): void
    {
        if (! in_array($this->filter, self::FILTERS, true)) {
            $this->filter = 'all';
        }
    }

    private function sanitizeSearch(): void
    {
        $this->search = trim(Str::substr($this->search, 0, 120));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function threadList(User $user, Collection $marketplaceUnread, Collection $orderUnread): Collection
    {
        $blockedIds = UserBlock::query()
            ->where('blocker_id', $user->getKey())
            ->pluck('blocked_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip();
        $blockingIds = UserBlock::query()
            ->where('blocked_id', $user->getKey())
            ->pluck('blocker_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip();

        $threads = $this->conversationQuery($user)->get()->map(function (MarketplaceConversation $conversation) use (
            $user,
            $marketplaceUnread,
            $orderUnread,
            $blockedIds,
            $blockingIds,
        ): array {
            $counterpart = (int) $conversation->buyer_id === (int) $user->getKey()
                ? $conversation->seller
                : $conversation->buyer;
            [$preview, $lastAt] = $this->latestActivity(
                [
                    [$conversation->latest_marketplace_message_body, $conversation->latest_marketplace_message_at],
                    [$conversation->latest_order_message_body, $conversation->latest_order_message_at],
                ],
                $conversation->last_message_at,
                $conversation->created_at,
            );
            $order = $conversation->order;
            $otherId = (int) ($counterpart?->getKey() ?? 0);

            return [
                'key' => 'c:'.$conversation->public_id,
                'name' => $this->participantName($counterpart),
                'avatar' => $counterpart?->avatarUrl(),
                'verified' => (bool) ($counterpart?->sellerProfile?->is_verified ?? false),
                'preview' => Str::limit($preview ?? __('No messages yet'), 90),
                'last_at' => $lastAt,
                'context' => $order !== null
                    ? __('Order :reference', ['reference' => $this->orderReference($order)])
                    : ($conversation->product?->title ?? __('Marketplace conversation')),
                'unread' => (int) $marketplaceUnread->get($conversation->getKey(), 0)
                    + (int) ($order !== null ? $orderUnread->get($order->getKey(), 0) : 0),
                'is_order' => $order !== null,
                'archived' => $conversation->status === MarketplaceConversationStatus::Archived,
                'blocked' => $conversation->status === MarketplaceConversationStatus::Blocked
                    || $blockedIds->has($otherId)
                    || $blockingIds->has($otherId),
                'order_url' => $order !== null ? $this->orderUrl($order, $user) : null,
                'store_url' => $this->storeUrl($counterpart),
            ];
        });

        if ($this->filter !== 'archived') {
            $threads = $threads->concat($this->standaloneOrderThreads($user, $orderUnread));
        }

        return $threads
            ->sortByDesc(static fn (array $thread): int => $thread['last_at']?->getTimestamp() ?? 0)
            ->take(100)
            ->values();
    }

    private function conversationQuery(User $user): Builder
    {
        $query = MarketplaceConversation::query();
        $this->constrainConversationParticipants($query, $user);

        $query
            ->with([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'buyer.sellerProfile:id,user_id,store_name,slug,is_verified',
                'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
                'product:id,title,slug',
                'order:id,uuid,order_number,status,buyer_id,seller_id',
                'order.p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            ])
            ->addSelect([
                'latest_marketplace_message_body' => MarketplaceMessage::query()
                    ->select('body')
                    ->whereColumn('conversation_id', 'marketplace_conversations.id')
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
                'latest_marketplace_message_at' => MarketplaceMessage::query()
                    ->select('created_at')
                    ->whereColumn('conversation_id', 'marketplace_conversations.id')
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
                'latest_order_message_body' => OrderMessage::query()
                    ->select('body')
                    ->whereColumn('order_id', 'marketplace_conversations.order_id')
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
                'latest_order_message_at' => OrderMessage::query()
                    ->select('created_at')
                    ->whereColumn('order_id', 'marketplace_conversations.order_id')
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
            ]);

        if ($this->filter === 'archived') {
            $query->where('status', MarketplaceConversationStatus::Archived->value);
        } else {
            $query->where('status', '!=', MarketplaceConversationStatus::Archived->value);
        }

        if ($this->filter === 'orders') {
            $query->whereNotNull('order_id');
        } elseif ($this->filter === 'unread') {
            $query
                ->where('status', MarketplaceConversationStatus::Active->value)
                ->where(function (Builder $unread) use ($user): Builder {
                    return $unread
                        ->whereHas('messages', UnreadMessageCounter::marketplaceUnreadConstraint($user))
                        ->orWhereHas('order.messages', UnreadMessageCounter::orderUnreadConstraint($user));
                });
        }

        if ($this->search !== '') {
            $this->applyConversationSearch($query, $this->search);
        }

        return $query
            ->orderByRaw('COALESCE(latest_order_message_at, latest_marketplace_message_at, last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->limit(60);
    }

    private function constrainConversationParticipants(Builder $query, User $user): Builder
    {
        if ($this->isBusinessWorkspace()) {
            return $query->where('seller_id', $user->getKey());
        }

        return $query->where(fn (Builder $participants): Builder => $participants
            ->where('buyer_id', $user->getKey())
            ->orWhere('seller_id', $user->getKey()));
    }

    private function constrainOrderParticipants(Builder $query, User $user): Builder
    {
        if ($this->isBusinessWorkspace()) {
            return $query->where(function (Builder $participants) use ($user): void {
                $participants
                    ->where(function (Builder $marketplaceOrders) use ($user): void {
                        $marketplaceOrders
                            ->where('seller_id', $user->getKey())
                            ->whereDoesntHave('p2pOrder');
                    })
                    ->orWhereHas('p2pOrder', fn (Builder $p2p): Builder => $p2p
                        ->where('merchant_id', $user->getKey()));
            });
        }

        return $query->where(fn (Builder $participants): Builder => $participants
            ->where('buyer_id', $user->getKey())
            ->orWhere('seller_id', $user->getKey())
            ->orWhereHas('p2pOrder', fn (Builder $p2p): Builder => $p2p
                ->where('buyer_id', $user->getKey())
                ->orWhere('merchant_id', $user->getKey())));
    }

    private function applyConversationSearch(Builder $query, string $search): void
    {
        $like = '%'.$search.'%';
        $query->where(function (Builder $matches) use ($like): void {
            $matches
                ->whereHas('buyer', fn (Builder $buyer): Builder => $buyer->where('name', 'like', $like))
                ->orWhereHas('seller', fn (Builder $seller): Builder => $seller->where('name', 'like', $like))
                ->orWhereHas('buyer.sellerProfile', fn (Builder $profile): Builder => $profile->where('store_name', 'like', $like))
                ->orWhereHas('seller.sellerProfile', fn (Builder $profile): Builder => $profile->where('store_name', 'like', $like))
                ->orWhereHas('product', fn (Builder $product): Builder => $product->where('title', 'like', $like))
                ->orWhereHas('order', fn (Builder $order): Builder => $order->where('order_number', 'like', $like))
                ->orWhereHas('messages', fn (Builder $messages): Builder => $messages
                    ->whereNull('deleted_at')
                    ->where('body', 'like', $like))
                ->orWhereHas('order.messages', fn (Builder $messages): Builder => $messages
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->where('body', 'like', $like));
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function standaloneOrderThreads(User $user, Collection $orderUnread): Collection
    {
        $query = $this->standaloneOrderQuery($user)
            ->with([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'buyer.sellerProfile:id,user_id,store_name,slug,is_verified',
                'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
                'p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            ])
            ->addSelect([
                'latest_order_message_body' => OrderMessage::query()
                    ->select('body')
                    ->whereColumn('order_id', 'orders.id')
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
                'latest_order_message_at' => OrderMessage::query()
                    ->select('created_at')
                    ->whereColumn('order_id', 'orders.id')
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(1),
            ]);

        if ($this->filter === 'unread') {
            $query->whereHas('messages', UnreadMessageCounter::orderUnreadConstraint($user));
        }

        if ($this->search !== '') {
            $this->applyOrderSearch($query, $this->search);
        }

        return $query
            ->orderByRaw('COALESCE(latest_order_message_at, orders.created_at) DESC')
            ->orderByDesc('orders.id')
            ->limit(60)
            ->get()
            ->map(function (Order $order) use ($user, $orderUnread): array {
                $counterpart = (int) $order->buyer_id === (int) $user->getKey()
                    ? $order->seller
                    : $order->buyer;
                [$preview, $lastAt] = $this->latestActivity(
                    [[$order->latest_order_message_body, $order->latest_order_message_at]],
                    $order->created_at,
                );

                return [
                    'key' => 'o:'.$order->uuid,
                    'name' => $this->participantName($counterpart),
                    'avatar' => $counterpart?->avatarUrl(),
                    'counterpart' => $counterpart,
                    'verified' => (bool) ($counterpart?->sellerProfile?->is_verified ?? false),
                    'preview' => Str::limit($preview ?? __('Start a conversation about this order'), 90),
                    'last_at' => $lastAt,
                    'context' => __('Order :reference', ['reference' => $this->orderReference($order)]),
                    'unread' => (int) $orderUnread->get($order->getKey(), 0),
                    'is_order' => true,
                    'archived' => false,
                    'blocked' => false,
                    'order_url' => $this->orderUrl($order, $user),
                    'store_url' => $this->storeUrl($counterpart),
                ];
            });
    }

    private function standaloneOrderQuery(User $user): Builder
    {
        $openMarketplaceStatuses = array_map(
            static fn (OrderStatus $status): string => $status->value,
            array_values(array_filter(
                OrderStatus::cases(),
                static fn (OrderStatus $status): bool => $status !== OrderStatus::PendingPayment && ! $status->isTerminal(),
            )),
        );

        $query = Order::query();
        $this->constrainOrderParticipants($query, $user);

        $query
            ->whereDoesntHave('marketplaceConversation')
            ->where(function (Builder $available) use ($openMarketplaceStatuses): Builder {
                return $available
                    ->whereHas('messages', fn (Builder $messages): Builder => $messages
                        ->where('is_internal', false)
                        ->whereNull('deleted_at'))
                    ->orWhere(function (Builder $open) use ($openMarketplaceStatuses): Builder {
                        return $open
                            ->whereNotNull('seller_id')
                            ->whereIn('status', $openMarketplaceStatuses);
                    })
                    ->orWhereHas('p2pOrder', fn (Builder $p2p): Builder => $p2p
                        ->whereIn('status', P2pOrderStatus::openValues()));
            });

        return $query;
    }

    private function applyOrderSearch(Builder $query, string $search): void
    {
        $like = '%'.$search.'%';
        $query->where(function (Builder $matches) use ($like): void {
            $matches
                ->where('order_number', 'like', $like)
                ->orWhereHas('buyer', fn (Builder $buyer): Builder => $buyer->where('name', 'like', $like))
                ->orWhereHas('seller', fn (Builder $seller): Builder => $seller->where('name', 'like', $like))
                ->orWhereHas('items', fn (Builder $items): Builder => $items->where('title_snapshot', 'like', $like))
                ->orWhereHas('messages', fn (Builder $messages): Builder => $messages
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->where('body', 'like', $like));
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    private function activeThread(User $user): ?array
    {
        if ($this->selected === '') {
            return null;
        }

        [$kind, $identifier] = array_pad(explode(':', $this->selected, 2), 2, '');
        abort_unless($identifier !== '', 404);

        if ($kind === 'c') {
            $query = MarketplaceConversation::query()->where('public_id', $identifier);
            $this->constrainConversationParticipants($query, $user);

            $conversation = $query->with([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'buyer.sellerProfile:id,user_id,store_name,slug,is_verified',
                'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
                'product:id,title,slug',
                'order:id,uuid,order_number,status,buyer_id,seller_id',
                'order.p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            ])
                ->firstOrFail();

            return $this->conversationThreadData($conversation, $user);
        }

        abort_unless($kind === 'o', 404);

        $order = $this->participantOrder($user, $identifier);
        $conversation = $order->marketplaceConversation;

        if ($conversation !== null) {
            $conversation->loadMissing([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'buyer.sellerProfile:id,user_id,store_name,slug,is_verified',
                'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
                'product:id,title,slug',
                'order.p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            ]);

            return $this->conversationThreadData($conversation, $user);
        }

        return $this->orderThreadData($order, $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function conversationThreadData(MarketplaceConversation $conversation, User $user): array
    {
        $counterpart = (int) $conversation->buyer_id === (int) $user->getKey()
            ? $conversation->seller
            : $conversation->buyer;
        $order = $conversation->order;

        if ($order !== null) {
            abort_unless($this->isOrderParticipant($order, $user), 404);
            $order->loadMissing([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
                'p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            ]);
        }

        $iBlocked = $counterpart !== null && UserBlock::query()
            ->where('blocker_id', $user->getKey())
            ->where('blocked_id', $counterpart->getKey())
            ->exists();
        $theyBlocked = $counterpart !== null && UserBlock::query()
            ->where('blocker_id', $counterpart->getKey())
            ->where('blocked_id', $user->getKey())
            ->exists();
        $archived = $conversation->status === MarketplaceConversationStatus::Archived;
        $blocked = $conversation->status === MarketplaceConversationStatus::Blocked || $iBlocked || $theyBlocked;
        $p2pOrder = $order?->p2pOrder;
        $composeReason = match (true) {
            $archived => __('This conversation is archived. Unarchive it to send a message.'),
            $blocked => __('Messaging is unavailable because this user is blocked.'),
            $order !== null => $this->orderComposeReason($order, $p2pOrder),
            default => null,
        };

        return [
            'key' => 'c:'.$conversation->public_id,
            'type' => $order !== null ? 'order' : 'direct',
            'name' => $this->participantName($counterpart),
            'avatar' => $counterpart?->avatarUrl(),
            'counterpart' => $counterpart,
            'verified' => (bool) ($counterpart?->sellerProfile?->is_verified ?? false),
            'store_url' => $this->storeUrl($counterpart),
            'product' => $conversation->product?->title,
            'archived' => $archived,
            'blocked' => $blocked,
            'i_blocked' => $iBlocked,
            'can_archive' => $conversation->status !== MarketplaceConversationStatus::Blocked,
            'can_block' => $order === null
                && ! $archived
                && $conversation->status !== MarketplaceConversationStatus::Blocked,
            'compose_reason' => $composeReason,
            'conversation_model' => $conversation,
            'order_model' => $order,
            'p2p_order' => $p2pOrder,
            'order' => $order !== null ? $this->orderDetails($order, $user) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function orderThreadData(Order $order, User $user): array
    {
        $p2pOrder = $order->p2pOrder;
        $counterpart = (int) $order->buyer_id === (int) $user->getKey()
            ? $order->seller
            : $order->buyer;

        return [
            'key' => 'o:'.$order->uuid,
            'type' => 'order',
            'name' => $this->participantName($counterpart),
            'avatar' => $counterpart?->avatarUrl(),
            'verified' => (bool) ($counterpart?->sellerProfile?->is_verified ?? false),
            'store_url' => $this->storeUrl($counterpart),
            'product' => null,
            'archived' => false,
            'blocked' => false,
            'i_blocked' => false,
            'can_archive' => false,
            'can_block' => false,
            'compose_reason' => $this->orderComposeReason($order, $p2pOrder),
            'conversation_model' => null,
            'order_model' => $order,
            'p2p_order' => $p2pOrder,
            'order' => $this->orderDetails($order, $user),
        ];
    }

    private function participantOrder(User $user, string $uuid): Order
    {
        $query = Order::query()->where('uuid', $uuid);
        $this->constrainOrderParticipants($query, $user);

        return $query->with([
            'buyer:id,name,avatar',
            'seller:id,name,avatar',
            'buyer.sellerProfile:id,user_id,store_name,slug,is_verified',
            'seller.sellerProfile:id,user_id,store_name,slug,is_verified',
            'p2pOrder:id,order_id,reference,status,buyer_id,merchant_id',
            'marketplaceConversation',
        ])
            ->firstOrFail();
    }

    private function isOrderParticipant(Order $order, User $user): bool
    {
        if ($this->isBusinessWorkspace()) {
            return $order->p2pOrder !== null
                ? (int) $order->p2pOrder->merchant_id === (int) $user->getKey()
                : (int) $order->seller_id === (int) $user->getKey();
        }

        return (int) $order->buyer_id === (int) $user->getKey()
            || (int) $order->seller_id === (int) $user->getKey()
            || ($order->p2pOrder !== null
                && ((int) $order->p2pOrder->buyer_id === (int) $user->getKey()
                    || (int) $order->p2pOrder->merchant_id === (int) $user->getKey()));
    }

    private function orderComposeReason(Order $order, ?P2pOrder $p2pOrder): ?string
    {
        if ($p2pOrder !== null) {
            return $p2pOrder->status->isTerminal()
                ? __('This P2P order is closed. Messages are read-only.')
                : null;
        }

        if ($order->seller_id === null
            || $order->status === OrderStatus::PendingPayment
            || $order->status->isTerminal()) {
            return __('This order is closed. Messages are read-only.');
        }

        return null;
    }

    /**
     * @return array{reference: string, status: string, url: string}
     */
    private function orderDetails(Order $order, User $user): array
    {
        $p2pOrder = $order->p2pOrder;

        if ($p2pOrder !== null) {
            return [
                'reference' => $p2pOrder->reference,
                'status' => $p2pOrder->status->label(),
                'url' => route(
                    (int) $p2pOrder->merchant_id === (int) $user->getKey() ? 'merchant.p2p.order' : 'p2p.order',
                    ['reference' => $p2pOrder->reference],
                ),
            ];
        }

        return [
            'reference' => $order->order_number,
            'status' => Str::headline($order->status->value),
            'url' => $this->isBusinessWorkspace()
                ? (($order->metadata['source'] ?? null) === 'gift_card'
                    ? route('giftcards.order.show', ['uuid' => $order->uuid])
                    : (in_array($order->metadata['source'] ?? null, ['marketplace', null], true)
                        ? route('seller.orders.show', ['uuid' => $order->uuid])
                        : route('marketplace.order.show', ['uuid' => $order->uuid])))
                : route('marketplace.order.show', ['uuid' => $order->uuid]),
        ];
    }

    private function orderReference(Order $order): string
    {
        return $order->p2pOrder?->reference ?? $order->order_number;
    }

    private function orderUrl(Order $order, User $user): string
    {
        return $this->orderDetails($order, $user)['url'];
    }

    private function participantName(?User $user): string
    {
        if ($user === null) {
            return __('Marketplace member');
        }

        return trim((string) $user->sellerProfile?->store_name) !== ''
            ? $user->sellerProfile->store_name
            : $user->name;
    }

    private function storeUrl(?User $user): ?string
    {
        $slug = $user?->sellerProfile?->slug;

        return is_string($slug) && $slug !== ''
            ? route('store.show', ['slug' => $slug])
            : null;
    }

    /**
     * @param  list<array{0: mixed, 1: mixed}>  $sources
     * @return array{0: string|null, 1: Carbon|null}
     */
    private function latestActivity(array $sources, mixed ...$fallbackDates): array
    {
        $latestBody = null;
        $latestAt = null;

        foreach ($sources as [$body, $date]) {
            $parsedDate = $this->parseDate($date);

            if (is_string($body) && $parsedDate !== null && ($latestAt === null || $parsedDate->gt($latestAt))) {
                $latestBody = $body;
                $latestAt = $parsedDate;
            }
        }

        foreach ($fallbackDates as $date) {
            $parsedDate = $this->parseDate($date);

            if ($parsedDate !== null && ($latestAt === null || $parsedDate->gt($latestAt))) {
                $latestAt = $parsedDate;
            }
        }

        return [$latestBody, $latestAt];
    }

    private function parseDate(mixed $date): ?Carbon
    {
        if ($date instanceof Carbon) {
            return $date;
        }

        return is_string($date) && trim($date) !== '' ? Carbon::parse($date) : null;
    }

    /**
     * @return Collection<int|string, int>
     */
    private function marketplaceUnreadCounts(User $user): Collection
    {
        return MarketplaceMessage::query()
            ->whereHas('conversation', function (Builder $conversation) use ($user): Builder {
                $conversation->where('status', MarketplaceConversationStatus::Active->value);

                return $this->constrainConversationParticipants($conversation, $user);
            })
            ->where(UnreadMessageCounter::marketplaceUnreadConstraint($user))
            ->selectRaw('conversation_id, COUNT(*) AS aggregate')
            ->groupBy('conversation_id')
            ->pluck('aggregate', 'conversation_id');
    }

    /**
     * @return Collection<int|string, int>
     */
    private function orderUnreadCounts(User $user): Collection
    {
        return OrderMessage::query()
            ->whereHas('order', fn (Builder $order): Builder => $this->constrainOrderParticipants($order, $user))
            ->where(UnreadMessageCounter::orderUnreadConstraint($user))
            ->selectRaw('order_id, COUNT(*) AS aggregate')
            ->groupBy('order_id')
            ->pluck('aggregate', 'order_id');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function activeMessageRows(?array $active, User $user): Collection
    {
        if ($active === null) {
            return collect();
        }

        $rows = collect();
        $conversation = $active['conversation_model'];
        $order = $active['order_model'];

        if ($conversation instanceof MarketplaceConversation) {
            $rows = $rows->concat(
                $conversation->messages()
                    ->whereNull('deleted_at')
                    ->with('sender:id,name')
                    ->reorder()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit($this->messageLimit)
                    ->get()
                    ->reverse()
                    ->map(fn (MarketplaceMessage $message): array => $this->messageRow($message, $user)),
            );
        }

        if ($order instanceof Order) {
            $rows = $rows->concat(
                $order->messages()
                    ->where('is_internal', false)
                    ->whereNull('deleted_at')
                    ->with('sender:id,name')
                    ->reorder()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit($this->messageLimit)
                    ->get()
                    ->reverse()
                    ->map(fn (OrderMessage $message): array => $this->messageRow($message, $user)),
            );
        }

        return $rows
            ->sort(static function (array $first, array $second): int {
                $byDate = $first['created_at']->getTimestamp() <=> $second['created_at']->getTimestamp();

                return $byDate !== 0 ? $byDate : strcmp($first['id'], $second['id']);
            })
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function messageRow(MarketplaceMessage|OrderMessage $message, User $user): array
    {
        $createdAt = $message->created_at;
        $isSystem = $message instanceof MarketplaceMessage
            ? $message->is_system || $message->sender_id === null
            : $message->sender_type === OrderMessageSenderType::System || $message->sender_id === null;

        return [
            'id' => ($message instanceof MarketplaceMessage ? 'm-' : 'o-').$message->getKey(),
            'body' => $message->body,
            'sender' => $message->sender?->name ?? __('Greenland'),
            'mine' => $message->sender_id !== null && (int) $message->sender_id === (int) $user->getKey(),
            'system' => $isSystem,
            'created_at' => $createdAt,
            'day' => $createdAt->toDateString(),
            'day_label' => $createdAt->isToday()
                ? __('Today')
                : ($createdAt->isYesterday() ? __('Yesterday') : $createdAt->translatedFormat('j M Y')),
            'time' => $createdAt->translatedFormat('H:i'),
        ];
    }

    private function hasEarlierMessages(?array $active): bool
    {
        if ($active === null) {
            return false;
        }

        $conversationCount = $active['conversation_model'] instanceof MarketplaceConversation
            ? $active['conversation_model']->messages()->whereNull('deleted_at')->count()
            : 0;
        $orderCount = $active['order_model'] instanceof Order
            ? $active['order_model']->messages()->where('is_internal', false)->whereNull('deleted_at')->count()
            : 0;

        return $conversationCount > $this->messageLimit || $orderCount > $this->messageLimit;
    }

    private function markSelectedRead(): void
    {
        $user = $this->authenticatedUser();
        $this->markThreadRead($this->activeThread($user), $user);
    }

    /**
     * @param  array<string, mixed>|null  $active
     */
    private function markThreadRead(?array $active, User $user): void
    {

        if ($active === null) {
            return;
        }

        if ($active['conversation_model'] instanceof MarketplaceConversation) {
            $this->markConversationReadIfNeeded($active['conversation_model'], $user);
        }

        if ($active['order_model'] instanceof Order) {
            $this->markOrderReadIfNeeded($active['order_model'], $user);
        }
    }

    private function markConversationReadIfNeeded(MarketplaceConversation $conversation, User $user): void
    {
        $latestId = $conversation->messages()->reorder()->latest('id')->value('id');
        $readId = $conversation->reads()->where('user_id', $user->getKey())->value('last_read_message_id');

        if ((string) $latestId !== (string) $readId) {
            $conversation->markMessagesRead($user);
        }
    }

    private function markOrderReadIfNeeded(Order $order, User $user): void
    {
        $latestId = $order->messages()
            ->where('is_internal', false)
            ->whereNull('deleted_at')
            ->reorder()
            ->latest('id')
            ->value('id');
        $readId = $order->messageReads()->where('user_id', $user->getKey())->value('last_read_message_id');

        if ((string) $latestId !== (string) $readId) {
            $order->markMessagesRead($user);
        }
    }

    private function sendMarketplaceMessage(MarketplaceConversation $conversation, User $user, string $body): void
    {
        DB::transaction(function () use ($conversation, $user, $body): void {
            $lockedConversation = MarketplaceConversation::query()
                ->whereKey($conversation->getKey())
                ->where(fn (Builder $participants): Builder => $this->constrainConversationParticipants($participants, $user))
                ->lockForUpdate()
                ->firstOrFail();
            $counterpartId = (int) $lockedConversation->buyer_id === (int) $user->getKey()
                ? (int) $lockedConversation->seller_id
                : (int) $lockedConversation->buyer_id;
            $counterpart = User::query()->findOrFail($counterpartId);

            if ($lockedConversation->status !== MarketplaceConversationStatus::Active
                || $user->isBlockedFrom($counterpart)) {
                throw ValidationException::withMessages([
                    'body' => __('This conversation is not available for new messages.'),
                ]);
            }

            MarketplaceMessage::query()->create([
                'conversation_id' => $lockedConversation->getKey(),
                'sender_id' => $user->getKey(),
                'body' => $body,
            ]);
        }, attempts: 3);
    }
}
