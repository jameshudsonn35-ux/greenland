<?php

namespace App\Services\P2p;

use App\Enums\HoldStatus;
use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Enums\OrderStatus;
use App\Enums\P2pChainStatus;
use App\Enums\P2pOrderStatus;
use App\Exceptions\P2pTradeException;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderHold;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\P2pAd;
use App\Models\P2pMerchant;
use App\Models\P2pOrder;
use App\Models\User;
use App\Notifications\P2pOrderNotification;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\P2p\P2pAmount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class P2pOrderService
{
    public function __construct(
        private readonly P2pGate $gate,
        private readonly OrderPaymentHandler $payments,
        private readonly OrderFundsLifecycleService $funds,
    ) {}

    /**
     * @return array{quantity: string, fiat: string}|null
     */
    public function quote(P2pAd $ad, string $mode, string $amount): ?array
    {
        try {
            $entered = P2pAmount::decimal($amount);
        } catch (InvalidArgumentException) {
            return null;
        }

        $currency = Currency::query()->where('code', $ad->fiat_currency)->where('is_active', true)->first();

        if ($currency === null) {
            return null;
        }

        try {
            $calculation = $this->calculateAmounts(
                $ad,
                $mode === 'qty' ? 'qty' : 'fiat',
                $entered,
                (int) $currency->decimal_places,
            );
        } catch (P2pTradeException) {
            return null;
        }

        return [
            'quantity' => (string) $calculation['quantity'],
            'fiat' => $calculation['fiat'],
        ];
    }

    public function create(
        User $buyer,
        string $adReference,
        string $mode,
        string $amount,
        string $receiveAddress,
        string $idempotencyKey,
    ): P2pOrder {
        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw P2pTradeException::invalidRequest();
        }

        try {
            $enteredAmount = P2pAmount::decimal($amount);
        } catch (InvalidArgumentException) {
            throw P2pTradeException::invalidAmount();
        }

        $mode = $mode === 'qty' ? 'qty' : 'fiat';
        $receiveAddress = trim($receiveAddress);

        return DB::transaction(function () use ($buyer, $adReference, $mode, $enteredAmount, $receiveAddress, $idempotencyKey): P2pOrder {
            $existing = P2pOrder::query()
                ->where('buyer_id', $buyer->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            $requestHash = $this->requestHash(
                $adReference,
                $mode,
                $this->normalizeDecimal($enteredAmount),
                $receiveAddress,
            );

            if ($existing !== null) {
                if (($existing->ad_snapshot['request_hash'] ?? null) !== $requestHash) {
                    throw P2pTradeException::idempotencyConflict();
                }

                return $existing;
            }

            if (! $this->gate->tradingIsOpen()) {
                throw P2pTradeException::tradingClosed();
            }

            if (setting_bool('auth.email_verification_required', true)
                && method_exists($buyer, 'hasVerifiedEmail')
                && ! $buyer->hasVerifiedEmail()) {
                throw P2pTradeException::notAuthorized();
            }

            $ad = P2pAd::query()
                ->with(['asset', 'network', 'assetNetwork', 'merchant'])
                ->where('reference', $adReference)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($ad === null
                || ! $ad->asset
                || ! $ad->network
                || ! $ad->assetNetwork
                || ! $ad->merchant
                || $ad->merchant->status->value !== 'approved'
                || ! $ad->asset->is_active
                || ! $ad->network->is_active
                || ! $ad->assetNetwork->is_active) {
                throw P2pTradeException::unavailable();
            }

            if ((int) $ad->user_id === (int) $buyer->getKey()) {
                throw P2pTradeException::ownOffer();
            }

            if ($ad->require_verified_buyer && ! $this->isIdentityVerified($buyer)) {
                throw P2pTradeException::verifiedBuyerRequired();
            }

            if (! $ad->network->validAddress($receiveAddress)) {
                throw P2pTradeException::invalidAddress();
            }

            $currency = Currency::query()->where('code', $ad->fiat_currency)->where('is_active', true)->first();

            if ($currency === null || ! $this->gate->currencyIsAvailable($ad->fiat_currency)) {
                throw P2pTradeException::tradingClosed();
            }

            $calculation = $this->calculateAmounts(
                $ad,
                $mode,
                $enteredAmount,
                (int) $currency->decimal_places,
            );
            $quantity = $calculation['quantity'];
            $fiatAmount = $calculation['fiat'];
            $available = P2pAmount::decimal($ad->total_qty)
                ->minus(P2pAmount::decimal($ad->reserved_qty))
                ->minus(P2pAmount::decimal($ad->sold_qty));

            if ($quantity->isGreaterThan($available)) {
                throw P2pTradeException::insufficientInventory();
            }

            $ad->forceFill([
                'reserved_qty' => (string) P2pAmount::decimal($ad->reserved_qty)
                    ->plus($quantity)
                    ->toScale(18, RoundingMode::Down),
            ])->save();

            $reference = $this->newReference();
            $order = $this->createMarketplaceOrder(
                $buyer,
                $ad,
                $reference,
                (string) $fiatAmount,
                $idempotencyKey,
            );
            $item = $this->createOrderItem($order, $ad, (string) $fiatAmount);
            $p2pOrder = P2pOrder::query()->create([
                'reference' => $reference,
                'order_id' => $order->getKey(),
                'order_item_id' => $item->getKey(),
                'p2p_ad_id' => $ad->getKey(),
                'buyer_id' => $buyer->getKey(),
                'merchant_id' => $ad->user_id,
                'p2p_asset_id' => $ad->p2p_asset_id,
                'p2p_network_id' => $ad->p2p_network_id,
                'asset_symbol' => $ad->asset->symbol,
                'network_code' => $ad->network->code,
                'contract_address' => $ad->assetNetwork->contract_address,
                'min_confirmations' => $ad->assetNetwork->min_confirmations,
                'fiat_currency' => $ad->fiat_currency,
                'price' => $ad->price,
                'quantity' => (string) $quantity->toScale(18, RoundingMode::Down),
                'fiat_amount' => $fiatAmount,
                'fee_amount' => '0',
                'receive_address' => $receiveAddress,
                'status' => P2pOrderStatus::AwaitingCrypto,
                'chain_status' => P2pChainStatus::Unverified,
                'expires_at' => now()->addMinutes(max(5, min(120, (int) $ad->fulfil_minutes))),
                'ad_snapshot' => [
                    'merchant' => $ad->merchant->display_name,
                    'asset' => $ad->asset->symbol,
                    'network' => $ad->network->name,
                    'network_code' => $ad->network->code,
                    'price' => (string) $ad->price,
                    'fiat_currency' => $ad->fiat_currency,
                    'quantity' => (string) $quantity->toScale(18, RoundingMode::Down),
                    'fiat_amount' => $fiatAmount,
                    'terms' => $ad->terms,
                    'request_hash' => $requestHash,
                ],
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->payments->collect($order, $buyer);
            User::query()->findOrFail($ad->user_id)->notify(new P2pOrderNotification(
                reference: $p2pOrder->reference,
                title: __('New P2P order'),
                body: __('A buyer placed order :reference. Open it to review the transfer details.', ['reference' => $p2pOrder->reference]),
                route: 'merchant.p2p.order',
            ));

            return $p2pOrder->refresh();
        }, attempts: 3);
    }

    public function markCryptoSent(User $seller, int $orderId, string $transactionHash): P2pOrder
    {
        return DB::transaction(function () use ($seller, $orderId, $transactionHash): P2pOrder {
            $order = P2pOrder::query()->with('network')->lockForUpdate()->findOrFail($orderId);

            if ((int) $order->merchant_id !== (int) $seller->getKey()) {
                throw P2pTradeException::notAuthorized();
            }

            if ($order->status !== P2pOrderStatus::AwaitingCrypto
                || $order->expires_at === null
                || $order->expires_at->isPast()
                || $order->network === null
                || ! $order->network->validTx(trim($transactionHash))) {
                throw P2pTradeException::invalidState();
            }

            $transactionHash = trim($transactionHash);
            $marketplaceOrder = Order::query()->lockForUpdate()->findOrFail($order->order_id);

            if ($marketplaceOrder->status !== OrderStatus::Paid) {
                throw P2pTradeException::invalidState();
            }

            $now = now();
            $confirmBy = $now->copy()->addMinutes(max(5, (int) setting('p2p.confirmation_window_minutes', 60)));
            $marketplaceOrder->forceFill([
                'status' => OrderStatus::AwaitingBuyerConfirmation,
                'fulfillment_state' => 'awaiting_buyer_confirmation',
                'seller_accepted_at' => $marketplaceOrder->seller_accepted_at ?? $now,
                'delivered_at' => $now,
                'row_version' => $marketplaceOrder->row_version + 1,
            ])->save();

            OrderStateTransition::query()->create([
                'order_id' => $marketplaceOrder->getKey(),
                'from_state' => OrderStatus::Paid->value,
                'to_state' => OrderStatus::AwaitingBuyerConfirmation->value,
                'actor_type' => 'seller',
                'actor_id' => $seller->getKey(),
                'reason_code' => 'p2p_crypto_transfer_submitted',
                'metadata' => ['p2p_order_reference' => $order->reference],
            ]);

            $order->forceFill([
                'status' => P2pOrderStatus::CryptoSent,
                'tx_hash' => $transactionHash,
                'chain_status' => P2pChainStatus::Unverified,
                'chain_confirmations' => 0,
                'chain_checked_at' => null,
                'crypto_sent_at' => $now,
                'confirm_by' => $confirmBy,
            ])->save();
            User::query()->findOrFail($order->buyer_id)->notify(new P2pOrderNotification(
                reference: $order->reference,
                title: __('Crypto transfer marked as sent'),
                body: __('The seller submitted a transaction reference. Check your wallet before confirming receipt.'),
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    public function confirmReceived(User $buyer, int $orderId): P2pOrder
    {
        return DB::transaction(function () use ($buyer, $orderId): P2pOrder {
            $order = P2pOrder::query()->lockForUpdate()->findOrFail($orderId);

            if ((int) $order->buyer_id !== (int) $buyer->getKey()) {
                throw P2pTradeException::notAuthorized();
            }

            if ($order->status !== P2pOrderStatus::CryptoSent || $order->order_id === null) {
                throw P2pTradeException::invalidState();
            }

            $marketplaceOrder = Order::query()->findOrFail($order->order_id);
            $this->funds->complete($marketplaceOrder, $buyer);
            $this->moveReservedInventoryToSold($order);
            $now = now();

            $order->forceFill([
                'status' => P2pOrderStatus::Completed,
                'completed_at' => $now,
                'completed_by' => 'buyer',
            ])->save();

            P2pMerchant::query()
                ->where('user_id', $order->merchant_id)
                ->increment('completed_count');

            if ($order->crypto_sent_at !== null) {
                P2pMerchant::query()
                    ->where('user_id', $order->merchant_id)
                    ->increment('release_seconds_total', max(0, $order->created_at->diffInSeconds($order->crypto_sent_at)));

                P2pMerchant::query()
                    ->where('user_id', $order->merchant_id)
                    ->increment('release_samples');
            }

            User::withTrashed()->findOrFail($order->merchant_id)->notify(new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order completed'),
                body: __('The buyer confirmed receipt and the order proceeds were released to your platform wallet.'),
                route: 'merchant.p2p.order',
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    public function cancel(User $buyer, int $orderId): P2pOrder
    {
        return DB::transaction(function () use ($buyer, $orderId): P2pOrder {
            $order = P2pOrder::query()->lockForUpdate()->findOrFail($orderId);

            if ((int) $order->buyer_id !== (int) $buyer->getKey()) {
                throw P2pTradeException::notAuthorized();
            }

            if ($order->status !== P2pOrderStatus::AwaitingCrypto || $order->order_id === null) {
                throw P2pTradeException::invalidState();
            }

            $marketplaceOrder = Order::query()->findOrFail($order->order_id);
            $this->funds->refundBeforeFulfillment($marketplaceOrder, $buyer);
            $this->releaseReservedInventory($order);

            $order->forceFill([
                'status' => P2pOrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => 'buyer',
                'cancel_reason' => 'buyer_cancelled_before_crypto_sent',
            ])->save();

            P2pMerchant::query()
                ->where('user_id', $order->merchant_id)
                ->increment('cancelled_count');
            User::withTrashed()->findOrFail($order->merchant_id)->notify(new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order cancelled'),
                body: __('The buyer cancelled before the crypto transfer was marked as sent. The wallet hold was refunded.'),
                route: 'merchant.p2p.order',
            ));
            User::withTrashed()->findOrFail($order->buyer_id)->notify(new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order cancelled'),
                body: __('You cancelled order :reference before the seller marked the crypto transfer as sent. The wallet hold was refunded.', [
                    'reference' => $order->reference,
                ]),
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    public function openDispute(User $participant, int $orderId, string $category, string $description): P2pOrder
    {
        return DB::transaction(function () use ($participant, $orderId, $category, $description): P2pOrder {
            $order = P2pOrder::query()->lockForUpdate()->findOrFail($orderId);
            $isBuyer = (int) $order->buyer_id === (int) $participant->getKey();
            $isSeller = (int) $order->merchant_id === (int) $participant->getKey();

            if (! $isBuyer && ! $isSeller) {
                throw P2pTradeException::notAuthorized();
            }

            $category = trim($category);
            $description = trim($description);

            if ($order->status !== P2pOrderStatus::CryptoSent
                || ($isSeller && ($order->confirm_by === null || $order->confirm_by->isFuture()))
                || preg_match('/^[a-z_]{2,40}$/', $category) !== 1
                || $description === ''
                || mb_strlen($description) > 4000) {
                throw P2pTradeException::invalidState();
            }

            $marketplaceOrder = Order::query()->lockForUpdate()->findOrFail($order->order_id);
            $hold = OrderHold::query()->where('order_id', $marketplaceOrder->getKey())->lockForUpdate()->first();

            if ($marketplaceOrder->status !== OrderStatus::AwaitingBuyerConfirmation
                || $hold === null
                || $hold->status !== HoldStatus::Held) {
                throw P2pTradeException::invalidState();
            }

            OrderDispute::query()->create([
                'uuid' => (string) Str::uuid(),
                'order_id' => $marketplaceOrder->getKey(),
                'opened_by' => $participant->getKey(),
                'category' => 'p2p_'.$category,
                'description' => $description,
                'state' => 'open',
            ]);

            $from = $marketplaceOrder->status->value;
            $marketplaceOrder->forceFill([
                'status' => OrderStatus::Disputed,
                'row_version' => $marketplaceOrder->row_version + 1,
            ])->save();
            $hold->forceFill([
                'status' => HoldStatus::Disputed,
                'row_version' => $hold->row_version + 1,
            ])->save();

            OrderStateTransition::query()->create([
                'order_id' => $marketplaceOrder->getKey(),
                'from_state' => $from,
                'to_state' => OrderStatus::Disputed->value,
                'actor_type' => $isBuyer ? 'buyer' : 'seller',
                'actor_id' => $participant->getKey(),
                'reason_code' => 'p2p_dispute_opened',
                'metadata' => ['p2p_order_reference' => $order->reference],
            ]);

            $order->forceFill(['status' => P2pOrderStatus::Disputed])->save();
            $buyerNotice = new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order under review'),
                body: __('A dispute was opened. The order funds remain restricted while staff review the case.'),
            );
            $sellerNotice = new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order under review'),
                body: __('A dispute was opened. The order funds remain restricted while staff review the case.'),
                route: 'merchant.p2p.order',
            );
            User::withTrashed()->findOrFail($order->buyer_id)->notify($buyerNotice);
            User::withTrashed()->findOrFail($order->merchant_id)->notify($sellerNotice);

            return $order->refresh();
        }, attempts: 3);
    }

    public function expire(P2pOrder $candidate): bool
    {
        return DB::transaction(function () use ($candidate): bool {
            $order = P2pOrder::query()->lockForUpdate()->find($candidate->getKey());

            if ($order === null
                || $order->status !== P2pOrderStatus::AwaitingCrypto
                || $order->expires_at === null
                || $order->expires_at->isFuture()) {
                return false;
            }

            if ($order->order_id === null) {
                throw new RuntimeException('An open P2P order is missing its marketplace order.');
            }

            $marketplaceOrder = Order::query()->findOrFail($order->order_id);
            $this->funds->refundBeforeFulfillmentBySystem($marketplaceOrder, 'p2p_crypto_deadline_expired');
            $this->releaseReservedInventory($order);
            $order->forceFill([
                'status' => P2pOrderStatus::Expired,
                'cancelled_at' => now(),
                'cancelled_by' => 'system',
                'cancel_reason' => 'crypto_deadline_expired',
            ])->save();

            P2pMerchant::query()
                ->where('user_id', $order->merchant_id)
                ->increment('cancelled_count');
            $buyerNotice = new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order expired'),
                body: __('The seller did not mark the crypto transfer as sent in time. The order funds were refunded to the buyer wallet.'),
            );
            $sellerNotice = new P2pOrderNotification(
                reference: $order->reference,
                title: __('P2P order expired'),
                body: __('The seller did not mark the crypto transfer as sent in time. The order funds were refunded to the buyer wallet.'),
                route: 'merchant.p2p.order',
            );
            User::withTrashed()->findOrFail($order->buyer_id)->notify($buyerNotice);
            User::withTrashed()->findOrFail($order->merchant_id)->notify($sellerNotice);

            return true;
        }, attempts: 3);
    }

    public function escalateOverdue(P2pOrder $candidate): bool
    {
        $order = P2pOrder::query()
            ->whereKey($candidate->getKey())
            ->where('status', P2pOrderStatus::CryptoSent)
            ->whereNotNull('confirm_by')
            ->where('confirm_by', '<=', now())
            ->first();

        if ($order === null) {
            return false;
        }

        $seller = User::query()->find($order->merchant_id);

        if ($seller === null) {
            throw new RuntimeException('The P2P merchant for an overdue order no longer exists.');
        }

        $this->openDispute(
            $seller,
            (int) $order->getKey(),
            'buyer_confirmation_timeout',
            __('The buyer has not confirmed receipt before the confirmation deadline.'),
        );

        return true;
    }

    /**
     * @return array{quantity: BigDecimal, fiat: string}
     */
    private function calculateAmounts(P2pAd $ad, string $mode, BigDecimal $entered, int $fiatDecimals): array
    {
        if ($entered->compareTo(0) <= 0) {
            throw P2pTradeException::invalidAmount();
        }

        $price = P2pAmount::decimal($ad->price);
        $assetDecimals = (int) $ad->asset->decimals;

        if ($mode === 'qty') {
            $quantity = $this->exactScale($entered, $assetDecimals);
            $fiat = $quantity
                ->multipliedBy($price)
                ->toScale($fiatDecimals, RoundingMode::HalfUp);
        } else {
            $fiatInput = $this->exactScale($entered, $fiatDecimals);
            $quantity = $fiatInput->dividedBy($price, $assetDecimals, RoundingMode::Down);
            $fiat = $quantity
                ->multipliedBy($price)
                ->toScale($fiatDecimals, RoundingMode::HalfUp);
        }

        if ($quantity->isZero() || $fiat->isZero() || $fiat->isNegative()) {
            throw P2pTradeException::invalidAmount();
        }

        if ($fiat->isLessThan(P2pAmount::decimal($ad->min_fiat_amount))
            || $fiat->isGreaterThan(P2pAmount::decimal($ad->max_fiat_amount))) {
            throw P2pTradeException::amountOutsideLimits();
        }

        $minimumQty = P2pAmount::decimal($ad->asset->min_qty);
        $maximumQty = P2pAmount::decimal($ad->asset->max_qty);
        $minimumNetworkAmount = P2pAmount::decimal($ad->assetNetwork->min_amount);

        if (($minimumQty->isGreaterThan(0) && $quantity->isLessThan($minimumQty))
            || ($maximumQty->isGreaterThan(0) && $quantity->isGreaterThan($maximumQty))
            || ($minimumNetworkAmount->isGreaterThan(0) && $quantity->isLessThan($minimumNetworkAmount))) {
            throw P2pTradeException::amountOutsideLimits();
        }

        return [
            'quantity' => $quantity->toScale(18, RoundingMode::Down),
            'fiat' => (string) $fiat->toScale(8, RoundingMode::HalfUp),
        ];
    }

    private function exactScale(BigDecimal $amount, int $scale): BigDecimal
    {
        if ($this->decimalScale($amount) > $scale) {
            throw P2pTradeException::invalidAmount();
        }

        return $amount->toScale($scale, RoundingMode::Down);
    }

    private function decimalScale(BigDecimal $amount): int
    {
        $parts = explode('.', (string) $amount, 2);

        return isset($parts[1]) ? strlen(rtrim($parts[1], '0')) : 0;
    }

    private function normalizeDecimal(BigDecimal $amount): string
    {
        $parts = explode('.', (string) $amount, 2);

        if (! isset($parts[1])) {
            return $parts[0];
        }

        $fraction = rtrim($parts[1], '0');

        return $fraction === '' ? $parts[0] : $parts[0].'.'.$fraction;
    }

    private function isIdentityVerified(User $buyer): bool
    {
        return $buyer->kycVerifications()
            ->where('subject_type', KycSubjectType::Individual->value)
            ->where('status', KycVerificationStatus::Approved)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    private function createMarketplaceOrder(User $buyer, P2pAd $ad, string $reference, string $fiatAmount, string $idempotencyKey): Order
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';
        $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

        $order = new Order;
        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $number,
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $ad->user_id,
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => $ad->fiat_currency,
            'subtotal' => $fiatAmount,
            'discount_amount' => '0',
            'fee_total' => '0',
            'tax_total' => '0',
            'total' => $fiatAmount,
            'seller_gross' => $fiatAmount,
            'seller_fee' => '0',
            'seller_net' => $fiatAmount,
            'idempotency_key' => 'p2p:'.$idempotencyKey,
            'metadata' => [
                'source' => 'p2p',
                'p2p_ad_id' => $ad->getKey(),
                'p2p_ad_reference' => $ad->reference,
                'p2p_order_reference' => $reference,
            ],
        ])->save();

        return $order;
    }

    private function createOrderItem(Order $order, P2pAd $ad, string $fiatAmount): OrderItem
    {
        $item = new OrderItem;
        $item->forceFill([
            'order_id' => $order->getKey(),
            'product_id' => null,
            'title_snapshot' => __('P2P purchase: :asset on :network', [
                'asset' => $ad->asset->symbol,
                'network' => $ad->network->name,
            ]),
            'quantity' => 1,
            'unit_price' => $fiatAmount,
            'line_total' => $fiatAmount,
            'currency_code' => $ad->fiat_currency,
            'fulfillment_mode' => 'p2p_crypto',
            'status' => OrderStateMap::ITEM_PENDING,
            'options' => [
                'p2p_ad_reference' => $ad->reference,
                'asset_symbol' => $ad->asset->symbol,
                'network_code' => $ad->network->code,
                'price' => (string) $ad->price,
            ],
        ])->save();

        return $item;
    }

    private function releaseReservedInventory(P2pOrder $order): void
    {
        $ad = P2pAd::query()->lockForUpdate()->findOrFail($order->p2p_ad_id);
        $reserved = P2pAmount::decimal($ad->reserved_qty)
            ->minus(P2pAmount::decimal($order->quantity));

        if ($reserved->isNegative()) {
            throw new RuntimeException('P2P ad inventory reservation does not reconcile.');
        }

        $ad->forceFill(['reserved_qty' => (string) $reserved->toScale(18, RoundingMode::Down)])->save();
    }

    private function moveReservedInventoryToSold(P2pOrder $order): void
    {
        $ad = P2pAd::query()->lockForUpdate()->findOrFail($order->p2p_ad_id);
        $quantity = P2pAmount::decimal($order->quantity);
        $reserved = P2pAmount::decimal($ad->reserved_qty)->minus($quantity);

        if ($reserved->isNegative()) {
            throw new RuntimeException('P2P ad inventory reservation does not reconcile.');
        }

        $ad->forceFill([
            'reserved_qty' => (string) $reserved->toScale(18, RoundingMode::Down),
            'sold_qty' => (string) P2pAmount::decimal($ad->sold_qty)->plus($quantity)->toScale(18, RoundingMode::Down),
        ])->save();
    }

    private function requestHash(string $adReference, string $mode, string $amount, string $address): string
    {
        return hash('sha256', json_encode([
            'ad' => $adReference,
            'mode' => $mode,
            'amount' => $amount,
            'address' => $address,
        ], JSON_THROW_ON_ERROR));
    }

    private function newReference(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'P2P'.Str::upper(Str::random(13));

            if (! P2pOrder::query()->where('reference', $reference)->exists()) {
                return $reference;
            }
        }

        throw new RuntimeException('Unable to allocate a unique P2P order reference.');
    }
}
