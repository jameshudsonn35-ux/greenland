<?php

namespace App\Http\Controllers\Marketplace;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\SellerReportContext;
use App\Enums\SellerReportReason;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SellerReport;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Services\Marketplace\MarketplaceOrderChat;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class MarketplaceOrderController extends Controller
{
    public function show(Request $request, string $uuid): Response
    {
        $participant = $request->user();
        abort_unless($participant instanceof User, 403);
        $showingBusinessOrderDesk = $request->routeIs('seller.orders.show');
        $order = ($showingBusinessOrderDesk
            ? $this->marketplaceSellerOrder($participant, $uuid)
            : $this->participantOrder($participant, $uuid))->loadMissing([
                'hold',
                'deliveries' => fn ($deliveries) => $deliveries->orderByDesc('delivered_at')->orderByDesc('id'),
                'buyer:id,name,avatar,created_at',
                'seller:id,name,avatar,created_at',
                'seller.sellerProfile:id,user_id,store_name,slug,status,image,image_alt,media_type,icon,glyph,color,is_verified,avg_rating,reviews_count,completed_orders_count',
                'transitions:id,order_id,from_state,to_state,actor_type,created_at',
            ]);
        $order->markMessagesRead($participant);
        $viewerIsBuyer = (int) $order->buyer_id === (int) $participant->getKey();
        $sellerNetIsPositive = MoneyMath::decimal($order->seller_net)->compareTo(0) > 0;
        $holdCanBeReleased = $order->hold !== null && ($sellerNetIsPositive
            ? in_array($order->hold->status, [HoldStatus::Held, HoldStatus::ReleaseEligible], true)
            : $order->hold->status === HoldStatus::NotHeld);
        $canSellerMarkDelivered = $showingBusinessOrderDesk
            && (int) $order->seller_id === (int) $participant->getKey()
            && $order->payment_state === OrderStateMap::PAYMENT_PAID
            && in_array($order->status, [
                OrderStatus::Paid,
                OrderStatus::SellerAccepted,
                OrderStatus::InProgress,
            ], true)
            && $holdCanBeReleased;
        $review = $viewerIsBuyer
            ? $order->reviews()->where('reviewer_id', $participant->getKey())->first()
            : null;
        $canReportSeller = $viewerIsBuyer && $this->canReportSeller($order);
        $hasReportedSeller = $canReportSeller && SellerReport::query()
            ->where('reporter_id', $participant->getKey())
            ->where('context', SellerReportContext::Marketplace->value)
            ->where('context_id', $order->getKey())
            ->exists();

        $items = DB::table('order_items')->where('order_id', $order->getKey())
            ->get(['title_snapshot', 'image_snapshot', 'quantity', 'unit_price', 'line_total', 'currency_code']);
        $messages = $order->messages()
            ->whereNull('deleted_at')
            ->where('is_internal', false)
            ->with('sender:id,name')
            ->get();

        return response()->view('marketplace.order', [
            'order' => $order,
            'items' => $items,
            'messages' => $messages,
            'latestDelivery' => $order->deliveries->first(),
            'canSellerMarkDelivered' => $canSellerMarkDelivered,
            'viewerIsBuyer' => $viewerIsBuyer,
            'review' => $review,
            'canLeaveReview' => $viewerIsBuyer && $review === null && $this->isReviewable($order),
            'canReportSeller' => $canReportSeller,
            'hasReportedSeller' => $hasReportedSeller,
            'reportReasons' => SellerReportReason::cases(),
            'showingBusinessOrderDesk' => $showingBusinessOrderDesk,
        ])
            ->withHeaders(['Cache-Control' => 'private, no-store']);
    }

    public function sendMessage(Request $request, string $uuid, MarketplaceOrderChat $chat): RedirectResponse
    {
        $sender = $request->user();
        abort_unless($sender instanceof User, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $order = $request->routeIs('seller.orders.messages.store')
            ? $this->marketplaceSellerOrder($sender, $uuid)
            : $this->participantOrder($sender, $uuid);

        $chat->send($sender, $order, $validated['body']);

        $showRoute = $request->routeIs('seller.orders.messages.store')
            ? 'seller.orders.show'
            : 'marketplace.order.show';

        return redirect()->route($showRoute, ['uuid' => $uuid])
            ->with('status', __('Message sent.'));
    }

    public function complete(Request $request, string $uuid, OrderFundsLifecycleService $funds): RedirectResponse
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);
        $order = $this->buyerOrder($buyer, $uuid);

        try {
            $funds->complete($order, $buyer);
        } catch (CheckoutException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return redirect()->route('marketplace.order.show', ['uuid' => $uuid])
            ->with('status', __('Order completed and seller proceeds released to their wallet.'));
    }

    public function deliver(Request $request, string $uuid, OrderFundsLifecycleService $funds): RedirectResponse
    {
        $seller = $request->user();
        abort_unless($seller instanceof User, 403);

        $validated = $request->validate([
            'delivery_note' => ['required', 'string', 'max:5000'],
        ]);
        $order = $this->marketplaceSellerOrder($seller, $uuid);

        try {
            $funds->markDeliveredBySeller($order, $seller, $validated['delivery_note']);
        } catch (CheckoutException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return redirect()->route('seller.orders.show', ['uuid' => $uuid])
            ->with('status', __('Delivery submitted. The buyer can review and confirm to release your earnings.'));
    }

    public function refund(Request $request, string $uuid, OrderFundsLifecycleService $funds): RedirectResponse
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);
        $order = $this->buyerOrder($buyer, $uuid);

        try {
            $funds->refundBeforeFulfillment($order, $buyer);
        } catch (CheckoutException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return redirect()->route('marketplace.order.show', ['uuid' => $uuid])
            ->with('status', __('The full order amount has been refunded to your wallet.'));
    }

    public function submitReview(Request $request, string $uuid): RedirectResponse
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $order = $this->buyerOrder($buyer, $uuid);

        $created = DB::transaction(function () use ($buyer, $order, $validated): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ((int) $lockedOrder->buyer_id !== (int) $buyer->getKey()
                || ! $this->isReviewable($lockedOrder)
                || $lockedOrder->reviews()->where('reviewer_id', $buyer->getKey())->exists()) {
                return false;
            }

            $productId = $lockedOrder->items()
                ->whereNotNull('product_id')
                ->orderBy('id')
                ->value('product_id');
            $comment = trim((string) ($validated['comment'] ?? ''));

            OrderReview::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'product_id' => $productId,
                'seller_id' => $lockedOrder->seller_id,
                'reviewer_id' => $buyer->getKey(),
                'rating' => (int) $validated['rating'],
                'comment' => $comment !== '' ? $comment : null,
            ]);

            $this->refreshReviewRatings(
                (int) $lockedOrder->seller_id,
                $productId !== null ? (int) $productId : null,
            );

            return true;
        }, attempts: 3);

        if (! $created) {
            return back()->withErrors(['review' => __('This order is not eligible for a review or already has one.')]);
        }

        return redirect()->route('marketplace.order.show', ['uuid' => $uuid])
            ->with('status', __('Thank you for reviewing the seller.'));
    }

    public function reportSeller(Request $request, string $uuid): RedirectResponse
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);

        $order = $this->buyerOrder($buyer, $uuid);
        abort_unless($this->canReportSeller($order), 404);

        $validated = $request->validate([
            'reason' => ['required', Rule::enum(SellerReportReason::class)],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $details = trim((string) ($validated['details'] ?? ''));

        $report = SellerReport::query()->firstOrCreate(
            [
                'reporter_id' => $buyer->getKey(),
                'context' => SellerReportContext::Marketplace->value,
                'context_id' => $order->getKey(),
            ],
            [
                'seller_id' => $order->seller_id,
                'reason' => $validated['reason'],
                'details' => $details !== '' ? $details : null,
            ],
        );

        return redirect()->route('marketplace.order.show', ['uuid' => $uuid])
            ->with('status', $report->wasRecentlyCreated
                ? __('Your report has been sent to Greenland Support for review.')
                : __('A report for this order has already been received.'));
    }

    private function buyerOrder(User $buyer, string $uuid): Order
    {
        // Return 404 to anyone except the buyer so an order's existence is never revealed.
        return Order::query()->where('uuid', $uuid)->where('buyer_id', $buyer->getKey())->firstOrFail();
    }

    private function isReviewable(Order $order): bool
    {
        return $order->seller_id !== null
            && ($order->status === OrderStatus::Completed
                || ($order->status === OrderStatus::Refunded && $order->cancel_reason === 'buyer_canceled_before_fulfillment'));
    }

    private function canReportSeller(Order $order): bool
    {
        return $order->seller_id !== null
            && $order->status !== OrderStatus::PendingPayment;
    }

    private function refreshReviewRatings(int $sellerId, ?int $productId): void
    {
        $sellerRatings = OrderReview::query()
            ->visible()
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay()
            ->where('seller_id', $sellerId)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        SellerProfile::query()->where('user_id', $sellerId)->update([
            'avg_rating' => round((float) ($sellerRatings?->average_rating ?? 0), 2),
            'reviews_count' => (int) ($sellerRatings?->review_count ?? 0),
        ]);

        if ($productId === null) {
            return;
        }

        $productRatings = OrderReview::query()
            ->visible()
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay()
            ->where('product_id', $productId)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        Product::query()->whereKey($productId)->update([
            'rating_avg' => round((float) ($productRatings?->average_rating ?? 0), 2),
            'reviews_count' => (int) ($productRatings?->review_count ?? 0),
        ]);
    }

    private function participantOrder(User $participant, string $uuid): Order
    {
        return Order::query()
            ->where('uuid', $uuid)
            ->where(function ($query) use ($participant): void {
                $query->where('buyer_id', $participant->getKey())
                    ->orWhere('seller_id', $participant->getKey());
            })
            ->firstOrFail();
    }

    private function marketplaceSellerOrder(User $seller, string $uuid): Order
    {
        return Order::query()
            ->forMarketplaceSeller($seller)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
