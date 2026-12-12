<?php

namespace App\Services\P2p;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\P2pOrderStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\Admin;
use App\Models\Currency;
use App\Models\DisputeDecision;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderHold;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\P2pAd;
use App\Models\P2pMerchant;
use App\Models\P2pOrder;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\P2pOrderNotification;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\P2p\P2pAmount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

final class P2pDisputeResolutionService
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function resolve(
        Admin $admin,
        int $p2pOrderId,
        string $decision,
        string $refundAmount,
        string $reason,
        ?string $evidenceSummary = null,
    ): P2pOrder {
        Gate::forUser($admin)->authorize('p2p-orders.resolve');

        $decision = trim($decision);
        $reason = trim($reason);
        $evidenceSummary = $evidenceSummary === null ? null : trim($evidenceSummary);

        if (! in_array($decision, ['full_refund', 'release', 'partial_refund'], true)) {
            throw ValidationException::withMessages([
                'decision' => __('Select a valid dispute outcome.'),
            ]);
        }

        if ($reason === '' || mb_strlen($reason) > 5000) {
            throw ValidationException::withMessages([
                'reason' => __('A resolution reason of at most 5,000 characters is required.'),
            ]);
        }

        if ($evidenceSummary !== null && mb_strlen($evidenceSummary) > 5000) {
            throw ValidationException::withMessages([
                'evidence_summary' => __('The evidence summary may not exceed 5,000 characters.'),
            ]);
        }

        try {
            $requestedRefund = P2pAmount::decimal($refundAmount);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'refund_amount' => __('Enter a valid refund amount.'),
            ]);
        }

        return DB::transaction(function () use ($admin, $p2pOrderId, $decision, $requestedRefund, $reason, $evidenceSummary): P2pOrder {
            $p2pOrder = P2pOrder::query()->lockForUpdate()->findOrFail($p2pOrderId);

            if ($p2pOrder->status !== P2pOrderStatus::Disputed || $p2pOrder->order_id === null) {
                throw ValidationException::withMessages([
                    'order' => __('Only an open P2P dispute can be resolved.'),
                ]);
            }

            $order = Order::query()->lockForUpdate()->findOrFail($p2pOrder->order_id);
            $hold = OrderHold::query()->where('order_id', $order->getKey())->lockForUpdate()->first();
            $dispute = OrderDispute::query()->where('order_id', $order->getKey())->lockForUpdate()->first();
            $item = OrderItem::query()
                ->whereKey($p2pOrder->order_item_id)
                ->where('order_id', $order->getKey())
                ->lockForUpdate()
                ->first();

            if ($order->status !== OrderStatus::Disputed
                || $hold === null
                || $hold->status !== HoldStatus::Disputed
                || $dispute === null
                || ! in_array($dispute->state, ['open', 'awaiting_seller', 'under_review'], true)
                || $item === null
                || $order->seller_id !== $p2pOrder->merchant_id
                || ($order->metadata['source'] ?? null) !== 'p2p'
                || $hold->wallet_transaction_id === null) {
                throw ValidationException::withMessages([
                    'order' => __('The order, dispute, or wallet hold is not in a resolvable state.'),
                ]);
            }

            $merchant = P2pMerchant::query()
                ->where('user_id', $p2pOrder->merchant_id)
                ->lockForUpdate()
                ->first();

            if ($merchant === null) {
                throw new RuntimeException('The P2P merchant for a disputed order no longer exists.');
            }

            $currency = Currency::query()->where('code', $order->currency_code)->first();

            if ($currency === null) {
                throw new RuntimeException('The currency for a disputed P2P order no longer exists.');
            }

            $fiatDecimals = (int) $currency->decimal_places;
            $total = P2pAmount::decimal($order->total);

            if ($total->isZero()
                || P2pAmount::decimal($p2pOrder->fiat_amount)->compareTo($total) !== 0
                || P2pAmount::decimal($order->seller_net)->compareTo($total) !== 0
                || P2pAmount::decimal($hold->amount)->compareTo($total) !== 0
                || $hold->currency_code !== $order->currency_code
                || $p2pOrder->fiat_currency !== $order->currency_code) {
                throw new RuntimeException('P2P dispute amounts do not reconcile to the original order hold.');
            }

            $refund = match ($decision) {
                'full_refund' => $total,
                'release' => BigDecimal::zero(),
                'partial_refund' => $requestedRefund,
            };

            if ($decision === 'partial_refund') {
                if ($this->decimalScale($refund) > $fiatDecimals
                    || $refund->isZero()
                    || $refund->isGreaterThanOrEqualTo($total)) {
                    throw ValidationException::withMessages([
                        'refund_amount' => __('For a partial split, the refund must be greater than zero and less than the held total, using the currency precision.'),
                    ]);
                }
            }

            $release = $total->minus($refund);
            $refundString = (string) $refund->toScale(8, RoundingMode::Down);
            $releaseString = (string) $release->toScale(8, RoundingMode::Down);
            $releasedAssetAmount = $this->releasedAssetAmount($p2pOrder, $release, $fiatDecimals);
            $releasedAssetString = (string) $releasedAssetAmount->toScale(18, RoundingMode::Down);
            $currencyCode = $order->currency_code;
            $now = now();

            $decisionRecord = DisputeDecision::query()->forceCreate([
                'order_dispute_id' => $dispute->getKey(),
                'admin_id' => $admin->getKey(),
                'second_approver_id' => null,
                'decision' => $decision,
                'refund_amount' => $refundString,
                'release_amount' => $releaseString,
                'released_asset_amount' => $releasedAssetString,
                'released_asset_symbol' => $p2pOrder->asset_symbol,
                'reason' => $reason,
                'evidence_summary' => $evidenceSummary,
                'created_at' => $now,
            ]);

            $buyer = User::withTrashed()->findOrFail($p2pOrder->buyer_id);
            $seller = User::withTrashed()->findOrFail($p2pOrder->merchant_id);
            $holdAccount = $this->ledger->systemAccount(WalletAccountType::OrderHold, $currencyCode);
            $refundRecord = null;
            $refundTransaction = null;
            $settlement = null;

            if ($refund->isGreaterThan(0)) {
                $buyerAccount = $this->ledger->userAccount($buyer, WalletAccountType::UserAvailable, $currencyCode);

                if ($buyerAccount === null) {
                    throw new RuntimeException('The buyer wallet account for a disputed P2P order no longer exists.');
                }

                $refundRecord = Refund::query()->forceCreate([
                    'uuid' => (string) Str::uuid(),
                    'order_id' => $order->getKey(),
                    'amount' => $refundString,
                    'currency_code' => $currencyCode,
                    'reason' => $decision === 'full_refund' ? 'p2p_dispute_full_refund' : 'p2p_dispute_partial_refund',
                    'initiated_by_type' => 'admin',
                    'initiated_by_id' => $admin->getKey(),
                    'status' => 'initiated',
                    'idempotency_key' => 'p2p-dispute-refund:'.$dispute->uuid,
                ]);

                $refundTransaction = $this->ledger->post(
                    idempotencyKey: 'p2p-dispute-refund:'.$dispute->uuid,
                    kind: WalletEntryKind::Refund,
                    currency: $currencyCode,
                    gross: $refundString,
                    fee: '0',
                    net: $refundString,
                    user: $buyer,
                    reference: $refundRecord,
                    description: __('P2P dispute refund :reference', ['reference' => $p2pOrder->reference]),
                    lines: [
                        [
                            'account_id' => (int) $holdAccount->getKey(),
                            'debit' => $refundString,
                            'credit' => '0',
                            'memo' => __('Refund restricted funds for P2P order :reference', ['reference' => $p2pOrder->reference]),
                            'entry_type' => 'refund',
                        ],
                        [
                            'account_id' => (int) $buyerAccount->getKey(),
                            'debit' => '0',
                            'credit' => $refundString,
                            'memo' => __('P2P dispute refund :reference', ['reference' => $p2pOrder->reference]),
                            'entry_type' => 'refund',
                        ],
                    ],
                    metadata: [
                        'order_uuid' => $order->uuid,
                        'p2p_order_reference' => $p2pOrder->reference,
                        'dispute_decision_id' => $decisionRecord->getKey(),
                    ],
                    reversesTransactionId: (int) $hold->wallet_transaction_id,
                );

                $refundRecord->forceFill([
                    'status' => 'completed',
                    'wallet_transaction_id' => $refundTransaction->getKey(),
                    'completed_at' => $now,
                ])->save();
            }

            if ($release->isGreaterThan(0)) {
                $sellerAccount = $this->ledger->userAccount(
                    $seller,
                    WalletAccountType::UserAvailable,
                    $currencyCode,
                    create: true,
                );

                if ($sellerAccount === null) {
                    throw new RuntimeException('The seller wallet account for a disputed P2P order could not be created.');
                }

                $settlement = $this->ledger->post(
                    idempotencyKey: 'p2p-dispute-release:'.$dispute->uuid,
                    kind: WalletEntryKind::Sale,
                    currency: $currencyCode,
                    gross: $releaseString,
                    fee: '0',
                    net: $releaseString,
                    user: $seller,
                    reference: $decisionRecord,
                    description: __('P2P dispute release :reference', ['reference' => $p2pOrder->reference]),
                    lines: [
                        [
                            'account_id' => (int) $holdAccount->getKey(),
                            'debit' => $releaseString,
                            'credit' => '0',
                            'memo' => __('Release restricted funds for P2P order :reference', ['reference' => $p2pOrder->reference]),
                            'entry_type' => 'sale',
                        ],
                        [
                            'account_id' => (int) $sellerAccount->getKey(),
                            'debit' => '0',
                            'credit' => $releaseString,
                            'memo' => __('P2P dispute release :reference', ['reference' => $p2pOrder->reference]),
                            'entry_type' => 'sale',
                        ],
                    ],
                    metadata: [
                        'order_uuid' => $order->uuid,
                        'p2p_order_reference' => $p2pOrder->reference,
                        'dispute_decision_id' => $decisionRecord->getKey(),
                        'released_asset_amount' => $releasedAssetString,
                        'released_asset_symbol' => $p2pOrder->asset_symbol,
                    ],
                    reversesTransactionId: (int) $hold->wallet_transaction_id,
                );
            }

            $holdStatus = match ($decision) {
                'full_refund' => HoldStatus::Refunded,
                'release' => HoldStatus::Released,
                'partial_refund' => HoldStatus::PartiallySettled,
            };
            $hold->forceFill([
                'status' => $holdStatus,
                'settlement_wallet_transaction_id' => $settlement?->getKey(),
                'refund_wallet_transaction_id' => $refundTransaction?->getKey(),
                'released_at' => $release->isGreaterThan(0) ? $now : null,
                'refunded_at' => $refund->isGreaterThan(0) ? $now : null,
                'row_version' => $hold->row_version + 1,
            ])->save();

            $nextOrderStatus = match ($decision) {
                'full_refund' => OrderStatus::Refunded,
                'release' => OrderStatus::Completed,
                'partial_refund' => OrderStatus::PartiallyRefunded,
            };
            $paymentState = match ($decision) {
                'full_refund' => OrderStateMap::PAYMENT_REFUNDED,
                'release' => OrderStateMap::PAYMENT_PAID,
                'partial_refund' => OrderStateMap::PAYMENT_PARTIALLY_REFUNDED,
            };
            $fulfillmentState = match ($decision) {
                'full_refund' => OrderStateMap::FULFILLMENT_CANCELED,
                'release' => OrderStateMap::FULFILLMENT_COMPLETED,
                'partial_refund' => OrderStateMap::FULFILLMENT_PARTIALLY_COMPLETED,
            };
            $fromState = $order->status->value;
            $order->forceFill([
                'status' => $nextOrderStatus,
                'payment_state' => $paymentState,
                'fulfillment_state' => $fulfillmentState,
                'seller_gross' => $releaseString,
                'seller_net' => $releaseString,
                'refunded_at' => $refund->isGreaterThan(0) ? $now : null,
                'completed_at' => $decision === 'release' ? $now : null,
                'cancel_reason' => $decision === 'full_refund' ? 'p2p_dispute_full_refund' : $order->cancel_reason,
                'row_version' => $order->row_version + 1,
            ])->save();

            $this->settleAdInventory($p2pOrder, $releasedAssetAmount);

            $itemOptions = $item->options ?? [];
            $item->forceFill([
                'status' => match ($decision) {
                    'full_refund' => 'refunded',
                    'release' => 'completed',
                    'partial_refund' => 'partially_refunded',
                },
                'options' => array_merge($itemOptions, [
                    'p2p_settlement' => [
                        'decision' => $decision,
                        'released_asset_amount' => $releasedAssetString,
                        'released_asset_symbol' => $p2pOrder->asset_symbol,
                        'refund_amount' => $refundString,
                        'release_amount' => $releaseString,
                    ],
                ]),
            ])->save();

            OrderStateTransition::query()->create([
                'order_id' => $order->getKey(),
                'from_state' => $fromState,
                'to_state' => $nextOrderStatus->value,
                'actor_type' => 'admin',
                'actor_id' => $admin->getKey(),
                'reason_code' => 'p2p_dispute_'.$decision,
                'metadata' => [
                    'p2p_order_reference' => $p2pOrder->reference,
                    'dispute_decision_id' => $decisionRecord->getKey(),
                    'refund_id' => $refundRecord?->getKey(),
                    'refund_wallet_transaction_id' => $refundTransaction?->getKey(),
                    'settlement_wallet_transaction_id' => $settlement?->getKey(),
                    'refund_amount' => $refundString,
                    'release_amount' => $releaseString,
                    'released_asset_amount' => $releasedAssetString,
                    'released_asset_symbol' => $p2pOrder->asset_symbol,
                ],
            ]);

            $dispute->forceFill([
                'state' => 'resolved',
                'assigned_admin_id' => $admin->getKey(),
                'resolved_at' => $now,
                'resolution_code' => 'p2p_'.$decision,
            ])->save();

            $p2pStatus = match ($decision) {
                'full_refund' => P2pOrderStatus::Refunded,
                'release' => P2pOrderStatus::Completed,
                'partial_refund' => P2pOrderStatus::PartiallySettled,
            };
            $snapshot = $p2pOrder->ad_snapshot ?? [];
            $p2pOrder->forceFill([
                'status' => $p2pStatus,
                'quantity' => $decision === 'partial_refund' ? $releasedAssetString : $p2pOrder->quantity,
                'completed_at' => $decision === 'release' ? $now : null,
                'completed_by' => $decision === 'release' ? 'admin' : null,
                'ad_snapshot' => array_merge($snapshot, [
                    'settlement' => [
                        'decision' => $decision,
                        'released_asset_amount' => $releasedAssetString,
                        'released_asset_symbol' => $p2pOrder->asset_symbol,
                        'refund_amount' => $refundString,
                        'release_amount' => $releaseString,
                    ],
                ]),
            ])->save();

            if ($refund->isGreaterThan(0)) {
                $merchant->disputes_lost++;
            }

            if ($decision === 'release') {
                $merchant->completed_count++;

                if ($p2pOrder->crypto_sent_at !== null && $p2pOrder->created_at !== null) {
                    $merchant->release_seconds_total += max(
                        0,
                        (int) $p2pOrder->created_at->diffInSeconds($p2pOrder->crypto_sent_at),
                    );
                    $merchant->release_samples++;
                }
            }

            $merchant->save();

            $noticeBody = __(
                'Staff resolved P2P order :reference. Buyer refund: :refund. Seller wallet release: :release. Released crypto amount: :asset_amount :asset.',
                [
                    'reference' => $p2pOrder->reference,
                    'refund' => $currencyCode.' '.P2pAmount::fiat($refundString, $fiatDecimals),
                    'release' => $currencyCode.' '.P2pAmount::fiat($releaseString, $fiatDecimals),
                    'asset_amount' => P2pAmount::crypto($releasedAssetString, (int) $p2pOrder->asset->decimals),
                    'asset' => $p2pOrder->asset_symbol,
                ],
            );

            $buyer->notify(new P2pOrderNotification(
                reference: $p2pOrder->reference,
                title: __('P2P dispute resolved'),
                body: $noticeBody,
            ));
            $seller->notify(new P2pOrderNotification(
                reference: $p2pOrder->reference,
                title: __('P2P dispute resolved'),
                body: $noticeBody,
                route: 'merchant.p2p.order',
            ));

            return $p2pOrder->refresh();
        }, attempts: 3);
    }

    private function releasedAssetAmount(P2pOrder $p2pOrder, BigDecimal $release, int $fiatDecimals): BigDecimal
    {
        if ($release->isZero()) {
            return BigDecimal::zero();
        }

        $quantity = P2pAmount::decimal($p2pOrder->quantity);
        $price = P2pAmount::decimal($p2pOrder->price);
        $assetDecimals = (int) $p2pOrder->asset->decimals;

        if ($release->compareTo(P2pAmount::decimal($p2pOrder->fiat_amount)) === 0) {
            $released = $quantity;
        } else {
            $released = $release->dividedBy($price, $assetDecimals, RoundingMode::Down);
        }

        $quotedRelease = $released
            ->multipliedBy($price)
            ->toScale($fiatDecimals, RoundingMode::HalfUp);

        if ($released->isZero()
            || $released->isNegative()
            || $released->isGreaterThan($quantity)
            || $quotedRelease->compareTo($release) !== 0) {
            throw ValidationException::withMessages([
                'refund_amount' => __('The split does not match an exact crypto quantity at the order price and asset precision.'),
            ]);
        }

        return $released->toScale(18, RoundingMode::Down);
    }

    private function settleAdInventory(P2pOrder $p2pOrder, BigDecimal $releasedAssetAmount): void
    {
        $ad = P2pAd::query()
            ->with('assetNetwork')
            ->lockForUpdate()
            ->findOrFail($p2pOrder->p2p_ad_id);
        $reserved = P2pAmount::decimal($ad->reserved_qty)
            ->minus(P2pAmount::decimal($p2pOrder->quantity));
        $sold = P2pAmount::decimal($ad->sold_qty)->plus($releasedAssetAmount);

        if ((int) $ad->user_id !== (int) $p2pOrder->merchant_id
            || $reserved->isNegative()
            || $reserved->plus($sold)->isGreaterThan(P2pAmount::decimal($ad->total_qty))) {
            throw new RuntimeException('P2P ad inventory does not reconcile with the disputed order.');
        }

        $ad->forceFill([
            'reserved_qty' => (string) $reserved->toScale(18, RoundingMode::Down),
            'sold_qty' => (string) $sold->toScale(18, RoundingMode::Down),
        ])->save();
    }

    private function decimalScale(BigDecimal $amount): int
    {
        $parts = explode('.', (string) $amount, 2);

        return isset($parts[1]) ? strlen(rtrim($parts[1], '0')) : 0;
    }
}
