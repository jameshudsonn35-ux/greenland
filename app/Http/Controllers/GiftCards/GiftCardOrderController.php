<?php

namespace App\Http\Controllers\GiftCards;

use App\Exceptions\GiftCardTradeException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\User;
use App\Services\GiftCards\GiftCardOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;

final class GiftCardOrderController extends Controller
{
    public function show(Request $request, string $uuid): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $this->orderResponse($user, $uuid);
    }

    public function deliver(Request $request, string $uuid, GiftCardOrderService $orders): RedirectResponse
    {
        $seller = $request->user();
        abort_unless($seller instanceof User, 403);

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:500'],
            'pin' => ['nullable', 'string', 'max:100'],
            'serial' => ['nullable', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        if (collect($validated)->filter(fn (?string $value): bool => filled($value))->isEmpty()) {
            throw ValidationException::withMessages([
                'delivery' => __('Provide a gift-card code, PIN, serial number, or delivery instruction.'),
            ]);
        }

        try {
            $order = $orders->deliver($seller, $uuid, $validated);
        } catch (GiftCardTradeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return Redirect::route('giftcards.order.show', ['uuid' => $order->uuid])
            ->with('status', __('Gift-card details delivered securely.'));
    }

    public function reveal(Request $request, string $uuid, GiftCardOrderService $orders): Response
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);

        try {
            $delivery = $orders->reveal($buyer, $uuid);
        } catch (GiftCardTradeException $exception) {
            return $this->orderResponse($buyer, $uuid, error: $exception->getMessage());
        }

        return $this->orderResponse($buyer, $uuid, $delivery);
    }

    public function confirm(Request $request, string $uuid, GiftCardOrderService $orders): RedirectResponse
    {
        $buyer = $request->user();
        abort_unless($buyer instanceof User, 403);

        try {
            $order = $orders->confirmReceipt($buyer, $uuid);
        } catch (GiftCardTradeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return Redirect::route('giftcards.order.show', ['uuid' => $order->uuid])
            ->with('status', __('The order is complete and the seller has been paid.'));
    }

    public function cancel(Request $request, string $uuid, GiftCardOrderService $orders): RedirectResponse
    {
        $participant = $request->user();
        abort_unless($participant instanceof User, 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:300'],
        ]);

        try {
            $order = $orders->cancel($participant, $uuid, $validated['reason']);
        } catch (GiftCardTradeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return Redirect::route('giftcards.order.show', ['uuid' => $order->uuid])
            ->with('status', __('The order was cancelled and the buyer was refunded.'));
    }

    private function orderResponse(
        User $viewer,
        string $uuid,
        ?OrderDelivery $revealedDelivery = null,
        ?string $error = null,
    ): Response {
        $order = Order::query()
            ->where('uuid', $uuid)
            ->where(fn ($query) => $query
                ->where('buyer_id', $viewer->getKey())
                ->orWhere('seller_id', $viewer->getKey()))
            ->where('metadata->source', 'gift_card')
            ->with([
                'buyer:id,name',
                'seller:id,name',
                'items.giftCardOrder',
                'deliveries:id,order_id,seller_id,delivered_at,first_revealed_at',
            ])
            ->firstOrFail();

        return response()->view('gift-cards.order', [
            'order' => $order,
            'giftCardOrder' => $order->items->first()?->giftCardOrder,
            'viewerIsBuyer' => (int) $order->buyer_id === (int) $viewer->getKey(),
            'deliveryDetails' => $revealedDelivery !== null
                ? json_decode((string) $revealedDelivery->content_ciphertext, true, 512, JSON_THROW_ON_ERROR)
                : null,
            'error' => $error,
        ])->withHeaders(['Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache']);
    }
}
