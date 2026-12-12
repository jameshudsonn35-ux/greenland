<?php

namespace App\Livewire\BillPayments;

use App\Enums\BillAmountType;
use App\Enums\BillOrderStatus;
use App\Enums\BillPaymentType;
use App\Enums\BillRefundStatus;
use App\Exceptions\BillPaymentCheckoutException;
use App\Models\BillOrder;
use App\Models\BillProduct;
use App\Models\Country;
use App\Models\User;
use App\Services\Bills\BillPricing;
use App\Services\Bills\BillPurchaseService;
use App\Services\Providers\Bills\Data\BillPriceQuote;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Numbers\NumberUi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read bool $checkoutEnabled
 * @property-read list<array{id: int, iso2: string, name: string, flag: string, dial: string}> $countries
 * @property-read list<BillPaymentType> $services
 * @property-read Collection<int, BillProduct> $products
 * @property-read BillProduct|null $selectedProduct
 * @property-read BillPriceQuote|null $priceQuote
 * @property-read list<array{name: string, label: string, required: bool, type: string}> $customerFields
 * @property-read LengthAwarePaginator<int, array{reference: string, biller: string, product: string, paid: string, status: array{label: string, classes: string}, created: string}> $orderRows
 */
#[Layout('layouts.app')]
#[Title('Bill payments')]
class BillPaymentsHub extends Component
{
    use WithPagination;

    public string $countryId = '';

    public string $service = '';

    public string $productId = '';

    public string $amount = '';

    /** @var array<array-key, mixed> */
    public array $customerData = [];

    public string $clientKey = '';

    public string $recentReference = '';

    public function mount(): void
    {
        $this->clientKey = (string) Str::uuid();
    }

    #[Computed]
    public function checkoutEnabled(): bool
    {
        return app(BillPurchaseService::class)->checkoutIsOpen();
    }

    /** @return list<array{id: int, iso2: string, name: string, flag: string, dial: string}> */
    #[Computed]
    public function countries(): array
    {
        if (! $this->checkoutEnabled) {
            return [];
        }

        $countries = Country::query()
            ->whereHas('billProducts', fn (Builder $products): Builder => $products->sellable())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'iso2', 'name', 'phone_code'])
            ->map(static fn (Country $country): array => [
                'id' => (int) $country->getKey(),
                'iso2' => strtoupper($country->iso2),
                'name' => $country->name,
                'flag' => NumberUi::flag($country->iso2),
                'dial' => NumberUi::dial($country->phone_code),
            ])
            ->values()
            ->all();

        return array_values($countries);
    }

    /** @return list<BillPaymentType> */
    #[Computed]
    public function services(): array
    {
        if (! $this->checkoutEnabled || ! ctype_digit($this->countryId)) {
            return [];
        }

        $services = BillProduct::query()
            ->sellable()
            ->where('country_id', (int) $this->countryId)
            ->get(['service'])
            ->map(static fn (BillProduct $product): BillPaymentType => $product->service)
            ->unique(static fn (BillPaymentType $service): string => $service->value)
            ->values()
            ->all();

        return array_values($services);
    }

    /** @return Collection<int, BillProduct> */
    #[Computed]
    public function products(): Collection
    {
        if (! $this->checkoutEnabled || ! ctype_digit($this->countryId)
            || BillPaymentType::tryFrom($this->service) === null) {
            return new Collection;
        }

        return BillProduct::query()
            ->sellable()
            ->where('country_id', (int) $this->countryId)
            ->where('service', $this->service)
            ->orderBy('biller_name')
            ->orderBy('name')
            ->limit(100)
            ->get([
                'id',
                'service',
                'biller_name',
                'name',
                'amount_type',
                'currency_code',
                'fixed_amount',
                'minimum_amount',
                'maximum_amount',
                'customer_fields',
                'requires_validation',
            ]);
    }

    #[Computed]
    public function selectedProduct(): ?BillProduct
    {
        if (! ctype_digit($this->countryId) || ! ctype_digit($this->productId)
            || BillPaymentType::tryFrom($this->service) === null) {
            return null;
        }

        return BillProduct::query()
            ->sellable()
            ->where('country_id', (int) $this->countryId)
            ->where('service', $this->service)
            ->whereKey((int) $this->productId)
            ->first();
    }

    #[Computed]
    public function priceQuote(): ?BillPriceQuote
    {
        $product = $this->selectedProduct;

        if ($product === null) {
            return null;
        }

        return app(BillPricing::class)->quote(
            $product,
            $product->amount_type === BillAmountType::Fixed ? null : $this->amount,
        );
    }

    /** @return list<array{name: string, label: string, required: bool, type: string}> */
    #[Computed]
    public function customerFields(): array
    {
        $product = $this->selectedProduct;
        $fields = $product?->customer_fields;

        if ($fields === null) {
            return [];
        }

        $fields = array_values(array_filter($fields, static fn (mixed $field): bool => is_array($field)
            && is_string($field['name'] ?? null)
            && is_string($field['label'] ?? null)));

        return array_map(static fn (array $field): array => [
            'name' => $field['name'],
            'label' => $field['label'],
            'required' => ($field['required'] ?? false) === true,
            'type' => $field['type'] ?? 'text',
        ], $fields);
    }

    /** @return LengthAwarePaginator<int, array{reference: string, biller: string, product: string, paid: string, status: array{label: string, classes: string}, created: string}> */
    #[Computed]
    public function orderRows(): LengthAwarePaginator
    {
        $orders = BillOrder::query()
            ->select([
                'id',
                'reference',
                'user_id',
                'biller_name_snapshot',
                'product_name_snapshot',
                'quoted_price',
                'quote_currency',
                'status',
                'refund_status',
                'created_at',
            ])
            ->where('user_id', $this->user()->getKey())
            ->latest('id')
            ->paginate((int) config('bill-payments.orders_per_page', 6));

        return $orders->through(fn (BillOrder $order): array => [
            'reference' => $order->reference,
            'biller' => $order->biller_name_snapshot,
            'product' => $order->product_name_snapshot,
            'paid' => MoneyFormatter::format($order->quoted_price, $order->quote_currency),
            'status' => $this->statusPresentation($order->status, $order->refund_status),
            'created' => $order->created_at?->diffForHumans() ?? '',
        ]);
    }

    public function updatedCountryId(): void
    {
        $this->reset(['service', 'productId', 'amount', 'customerData', 'recentReference']);
        $this->resetPage();
    }

    public function updatedService(): void
    {
        $this->reset(['productId', 'amount', 'customerData', 'recentReference']);
        $this->resetPage();
    }

    public function updatedProductId(): void
    {
        $this->reset(['amount', 'customerData', 'recentReference']);

        $product = $this->selectedProduct;

        if ($product?->amount_type === BillAmountType::Fixed) {
            $this->amount = (string) $product->fixed_amount;
        }
    }

    public function purchase(BillPurchaseService $purchases): void
    {
        $quote = $this->priceQuote;
        $product = $this->selectedProduct;

        if (! $this->checkoutEnabled || $quote === null || $product === null) {
            $this->addError('checkout', __('Select an available bill product and review its price.'));

            return;
        }

        try {
            $order = $purchases->purchase(
                buyer: $this->user(),
                productId: (int) $product->getKey(),
                clientKey: $this->clientKey,
                amount: $product->amount_type === BillAmountType::Fixed ? null : $this->amount,
                seenTotal: $quote->total,
                customerData: $this->customerData,
                ip: request()->ip(),
            );
        } catch (BillPaymentCheckoutException $exception) {
            $this->addError('checkout', $exception->getMessage());

            return;
        }

        $this->recentReference = $order->reference;
        $this->clientKey = (string) Str::uuid();
        $this->customerData = [];
        $this->amount = $product->amount_type === BillAmountType::Fixed ? (string) $product->fixed_amount : '';
    }

    public function render(): View
    {
        return view('livewire.bill-payments.bill-payments-hub', [
            'countries' => $this->countries,
            'orders' => $this->orderRows,
        ]);
    }

    /** @return array{label: string, classes: string} */
    private function statusPresentation(BillOrderStatus $status, BillRefundStatus $refundStatus): array
    {
        return match ($status) {
            BillOrderStatus::Pending => ['label' => __('Queued'), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            BillOrderStatus::Processing => ['label' => __('Processing'), 'classes' => 'border-info/25 bg-info/10 text-info'],
            BillOrderStatus::Reconciling, BillOrderStatus::Unknown => ['label' => __('Checking status'), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            BillOrderStatus::Completed => ['label' => __('Completed'), 'classes' => 'border-success/25 bg-success/10 text-success'],
            BillOrderStatus::Failed, BillOrderStatus::Reversed => [
                'label' => $refundStatus === BillRefundStatus::Completed ? __('Refunded') : __('Refund processing'),
                'classes' => 'border-danger/25 bg-danger/10 text-danger',
            ],
        };
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
