<?php

namespace App\Livewire\P2p;

use App\Enums\P2pOrderStatus;
use App\Exceptions\P2pTradeException;
use App\Models\Currency;
use App\Models\P2pOrder;
use App\Models\User;
use App\Services\P2p\P2pOrderChat;
use App\Services\P2p\P2pOrderService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app', ['title' => 'P2P order'])]
class OrderShow extends Component
{
    #[Locked]
    public string $reference;

    #[Locked]
    public bool $sellerWorkspace = false;

    public string $panel = '';

    public string $transactionHash = '';

    public string $disputeCategory = 'not_received';

    public string $disputeDescription = '';

    public string $notice = '';

    public string $messageBody = '';

    public string $chatNotice = '';

    public function mount(string $reference, P2pOrderChat $chat): void
    {
        $this->reference = $reference;
        $this->sellerWorkspace = request()->routeIs('merchant.p2p.order');

        abort_unless($this->order !== null, 404);
        $user = auth()->user();

        if ($user instanceof User) {
            $chat->markRead($user, $this->reference);
        }
    }

    #[Computed]
    public function order(): ?P2pOrder
    {
        $userId = auth()->id();

        return P2pOrder::query()
            ->with(['asset', 'network', 'merchant', 'buyer', 'dispute.decisions'])
            ->where('reference', $this->reference)
            ->where(fn ($query) => $query->where('buyer_id', $userId)->orWhere('merchant_id', $userId))
            ->first();
    }

    public function openPanel(string $panel): void
    {
        $this->panel = \in_array($panel, ['sent', 'confirm', 'cancel', 'dispute'], true) ? $panel : '';
        $this->reset(['transactionHash', 'disputeDescription']);
        $this->disputeCategory = 'not_received';
        $this->notice = '';
        $this->resetErrorBag();
    }

    public function markCryptoSent(P2pOrderService $orders): void
    {
        $this->validate([
            'transactionHash' => ['required', 'string', 'max:128'],
        ]);

        $this->perform(function () use ($orders): void {
            $orders->markCryptoSent(auth()->user(), (int) $this->order?->getKey(), $this->transactionHash);
        }, __('Transfer marked as sent. The buyer has been notified.'));
    }

    public function confirmReceived(P2pOrderService $orders): void
    {
        $this->perform(function () use ($orders): void {
            $orders->confirmReceived(auth()->user(), (int) $this->order?->getKey());
        }, __('Receipt confirmed. The seller proceeds were released to their platform wallet.'));
    }

    public function cancel(P2pOrderService $orders): void
    {
        $this->perform(function () use ($orders): void {
            $orders->cancel(auth()->user(), (int) $this->order?->getKey());
        }, __('Order cancelled and wallet funds refunded.'));
    }

    public function openDispute(P2pOrderService $orders): void
    {
        $this->validate([
            'disputeCategory' => ['required', 'in:not_received,wrong_amount,wrong_network,other'],
            'disputeDescription' => ['required', 'string', 'max:4000'],
        ]);

        $this->perform(function () use ($orders): void {
            $orders->openDispute(
                auth()->user(),
                (int) $this->order?->getKey(),
                $this->disputeCategory,
                $this->disputeDescription,
            );
        }, __('Dispute submitted. The wallet hold remains restricted while staff review it.'));
    }

    public function sendMessage(P2pOrderChat $chat): void
    {
        $this->resetErrorBag('messageBody');
        $this->chatNotice = '';
        $this->validate([
            'messageBody' => ['required', 'string', 'max:4000'],
        ]);
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            $chat->send($user, $this->reference, $this->messageBody);
            $chat->markRead($user, $this->reference);
            $this->messageBody = '';
            $this->chatNotice = __('Message sent.');
        } catch (P2pTradeException $exception) {
            $this->addError('messageBody', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('messageBody', __('Your message was not sent. Please try again.'));
        }
    }

    public function refreshChat(P2pOrderChat $chat): void
    {
        $user = auth()->user();

        if ($user instanceof User) {
            $chat->markRead($user, $this->reference);
        }
    }

    public function render(P2pOrderChat $chat): View
    {
        $order = $this->order;
        abort_unless($order !== null, 404);

        $user = auth()->user();
        abort_unless($user instanceof User, 404);

        $isBuyer = (int) $order->buyer_id === (int) $user->getKey();
        $isSeller = (int) $order->merchant_id === (int) $user->getKey();
        $canDispute = $order->status === P2pOrderStatus::CryptoSent
            && ($isBuyer || ($isSeller && $order->confirm_by?->isPast()));
        $canSendMessages = ! $order->status->isTerminal();
        $resolution = $order->dispute?->decisions->sortByDesc('created_at')->first();

        return view('livewire.p2p.order-show', [
            'order' => $order,
            'chatMessages' => $chat->messages($user, $this->reference),
            'canSendMessages' => $canSendMessages,
            'resolution' => $resolution,
            'isBuyer' => $isBuyer,
            'isSeller' => $isSeller,
            'canDispute' => $canDispute,
            'ordersRoute' => $this->sellerWorkspace ? 'merchant.p2p.orders' : 'p2p.orders',
            'ordersRouteParams' => $this->sellerWorkspace ? ['side' => 'selling'] : [],
            'explorerUrl' => $order->tx_hash !== null ? $order->network?->explorerUrl($order->tx_hash) : null,
            'fiatDecimals' => (int) Currency::query()->where('code', $order->fiat_currency)->value('decimal_places'),
        ]);
    }

    private function perform(callable $action, string $successMessage): void
    {
        $this->resetErrorBag('action');
        $this->notice = '';

        try {
            $action();
            $this->notice = $successMessage;
            $this->panel = '';
            $this->reset(['transactionHash', 'disputeDescription']);
        } catch (P2pTradeException $exception) {
            $this->addError('action', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('action', __('Something went wrong. Nothing was changed. Please try again.'));
        } finally {
            unset($this->order);
        }
    }
}
