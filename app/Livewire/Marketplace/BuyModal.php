<?php

namespace App\Livewire\Marketplace;

use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\CheckoutService;
use App\Services\Marketplace\Checkout\PriceQuoter;
use App\Services\Marketplace\Checkout\Quote;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class BuyModal extends Component
{
    #[Locked]
    public ?int $productId = null;

    public ?int $variantId = null;

    public int $quantity = 1;

    #[Locked]
    public string $idempotencyKey = '';

    /** The total the buyer last saw. The server refuses the order if the real total no longer matches. */
    #[Locked]
    public string $seenTotal = '';

    public bool $open = false;

    #[On('open-buy-modal')]
    public function show(int $productId, ?int $variantId = null, int $quantity = 1): void
    {
        abort_if(auth()->guest(), 403);

        $this->resetErrorBag();

        if (! app(CheckoutService::class)->isOpen()) {
            $this->addError('purchase', CheckoutException::closed()->getMessage());

            return;
        }

        $this->productId = $productId;
        $this->variantId = $variantId;
        $this->quantity = max(1, $quantity);
        $this->idempotencyKey = (string) Str::uuid();
        $this->seenTotal = '';
        $this->open = true;
    }

    public function close(): void
    {
        $this->reset(['open', 'productId', 'variantId', 'quantity', 'idempotencyKey', 'seenTotal']);
        $this->resetErrorBag();
    }

    public function increment(): void
    {
        $this->quantity = min($this->quantity + 1, (int) config('marketplace.hard_max_quantity', 500));
    }

    public function decrement(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min($this->quantity, (int) config('marketplace.hard_max_quantity', 500)));
        $this->resetErrorBag('purchase');
    }

    public function updatedVariantId(): void
    {
        $this->resetErrorBag('purchase');
    }

    public function purchase(CheckoutService $checkout): void
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $this->resetErrorBag();

        try {
            $order = $checkout->place(
                $user,
                (int) $this->productId,
                $this->variantId,
                $this->quantity,
                $this->idempotencyKey,
                $this->seenTotal,
                request()->ip(),
            );
        } catch (CheckoutException $e) {
            $this->addError('purchase', $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);
            $this->addError('purchase', __('We could not place this order. Please try again.'));

            return;
        }

        $this->open = false;
        $this->redirectRoute('marketplace.order.show', ['uuid' => $order->uuid], navigate: true);
    }

    public function render()
    {
        $quote = $this->open ? $this->quote() : null;

        if ($quote !== null) {
            $this->seenTotal = $quote->total;
        }

        return view('livewire.marketplace.buy-modal', [
            'quote' => $quote,
            'variants' => $quote !== null ? $this->variantOptions($quote) : [],
        ]);
    }

    private function quote(): ?Quote
    {
        if ($this->productId === null) {
            return null;
        }

        try {
            return app(PriceQuoter::class)->quote($this->productId, $this->variantId, $this->quantity);
        } catch (CheckoutException $e) {
            $this->addError('purchase', $e->getMessage());

            return null;
        }
    }

    /** @return list<array{id: int, name: string, label: string}> */
    private function variantOptions(Quote $quote): array
    {
        return \Illuminate\Support\Facades\DB::table('product_variants')
            ->where('product_id', $quote->productId)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'price'])
            ->map(fn (object $v) => [
                'id' => (int) $v->id,
                'name' => (string) $v->name,
                'label' => \App\Support\Marketplace\MoneyFormatter::format($v->price, $quote->currency),
            ])->all();
    }
}