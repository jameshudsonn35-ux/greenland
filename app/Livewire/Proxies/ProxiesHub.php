<?php

namespace App\Livewire\Proxies;

use App\Enums\ProxyOrderStatus;
use App\Exceptions\ProxyPurchaseException;
use App\Models\ProxyOrder;
use App\Models\ProxyProduct;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Proxies\ProxyPricing;
use App\Services\Proxies\ProxyPurchaseService;
use App\Support\Marketplace\MoneyFormatter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Proxy services')]
class ProxiesHub extends Component
{
    use WithPagination;

    public string $search = '';

    #[Locked]
    public ?int $selectedProductId = null;

    public string $quantity = '1';

    public bool $acceptTerms = false;

    public ?string $notice = null;

    #[Locked]
    public string $purchaseKey;

    #[Locked]
    public string $quotedAmount = '';

    public function mount(): void
    {
        $this->purchaseKey = (string) Str::uuid();

        if (request()->query('tab') === 'orders') {
            $this->tab = 'orders';
        }
    }

    #[Computed]
    public function checkoutEnabled(): bool
    {
        return app(ProxyPurchaseService::class)->checkoutIsOpen();
    }

    /** @return Collection<int, ProxyProduct> */
    #[Computed]
    public function products(): Collection
    {
        $search = trim($this->search);
        $purchaseService = app(ProxyPurchaseService::class);

        return ProxyProduct::query()
            ->sellable()
            ->with(['country:id,name,iso2', 'provider:id,name'])
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('country', fn (Builder $country): Builder => $country->where('name', 'like', '%'.$search.'%'));
            }))
            ->orderBy('priority')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (ProxyProduct $product): bool => $purchaseService->isDisplayable($product))
            ->values();
    }

    #[Computed]
    public function selectedProduct(): ?ProxyProduct
    {
        if ($this->selectedProductId === null) {
            return null;
        }

        return $this->products->firstWhere('id', $this->selectedProductId);
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return ProxyOrder::query()
            ->where('user_id', $this->user()->getKey())
            ->with([
                'product:id,name,proxy_type,pricing_model',
                'country:id,name,iso2',
            ])
            ->latest('id')
            ->paginate(8);
    }

    public function selectProduct(int $productId): void
    {
        $product = $this->products->firstWhere('id', $productId);

        if (! $product instanceof ProxyProduct) {
            $this->selectedProductId = null;
            $this->quotedAmount = '';
            $this->notice = __('This proxy offer is no longer available.');

            return;
        }

        $this->selectedProductId = (int) $product->getKey();
        $this->quantity = (string) $product->min_quantity;
        $this->acceptTerms = false;
        $this->notice = null;
        $this->refreshQuote();
    }

    public function updatedQuantity(): void
    {
        $this->refreshQuote();
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['catalog', 'orders'], true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public string $tab = 'catalog';

    public function purchase(): void
    {
        $this->validate([
            'quantity' => ['required', 'string', 'max:32'],
            'acceptTerms' => ['accepted'],
        ]);

        if ($this->selectedProductId === null || $this->quotedAmount === '') {
            throw ProxyPurchaseException::invalid();
        }

        try {
            app(ProxyPurchaseService::class)->purchase(
                buyer: $this->user(),
                productId: $this->selectedProductId,
                clientKey: $this->purchaseKey,
                quantity: $this->quantity,
                seenAmount: $this->quotedAmount,
                ip: request()->ip(),
            );
        } catch (ProxyPurchaseException $exception) {
            $this->refreshQuote();
            $this->notice = $exception->getMessage();

            return;
        } catch (CheckoutException $exception) {
            $this->notice = $exception->getMessage();

            return;
        }

        $this->purchaseKey = (string) Str::uuid();
        $this->acceptTerms = false;
        $this->tab = 'orders';
        $this->resetPage();
        unset($this->orders);
        $this->notice = __('Your proxy order was placed. Provisioning will appear here shortly.');
    }

    public function render(): View
    {
        return view('livewire.proxies.proxies-hub', [
            'copy' => (array) config('proxies.copy', []),
        ]);
    }

    public function priceLabel(?ProxyProduct $product): string
    {
        if ($product === null || $this->quotedAmount === '') {
            return '—';
        }

        $quote = app(ProxyPricing::class)->quote($product, $this->quantity);

        return $quote === null ? '—' : MoneyFormatter::format($quote, $product->sell_currency);
    }

    public function unitPriceLabel(ProxyProduct $product): string
    {
        return MoneyFormatter::format((string) $product->sell_price, $product->sell_currency);
    }

    /** @return array{label: string, classes: string} */
    public function statusPresentation(ProxyOrderStatus $status): array
    {
        return match ($status) {
            ProxyOrderStatus::Active => ['label' => __('Active'), 'classes' => 'border-success/25 bg-success/10 text-success'],
            ProxyOrderStatus::Provisioning, ProxyOrderStatus::Pending => ['label' => $status->label(), 'classes' => 'border-info/25 bg-info/10 text-info'],
            ProxyOrderStatus::NeedsReview => ['label' => $status->label(), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            ProxyOrderStatus::Failed, ProxyOrderStatus::Cancelled => ['label' => $status->label(), 'classes' => 'border-danger/25 bg-danger/10 text-danger'],
            default => ['label' => $status->label(), 'classes' => 'border-line bg-surface-2 text-muted'],
        };
    }

    private function refreshQuote(): void
    {
        $product = $this->selectedProduct;

        if ($product === null) {
            $this->quotedAmount = '';

            return;
        }

        $this->quotedAmount = app(ProxyPricing::class)->quote($product, $this->quantity) ?? '';
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
