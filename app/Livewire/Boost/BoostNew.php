<?php

namespace App\Livewire\Boost;

use App\Services\Boost\BoostCatalog;
use App\Services\Boost\BoostGate;
use App\Services\Boost\BoostOrderException;
use App\Services\Boost\BoostOrderService;
use App\Services\Boost\BoostQuote;
use App\Services\Boost\Contracts\BoostFunds;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class BoostNew extends Component
{
    use WithPagination;

    public string $platform = '';

    public string $type = '';

    public string $previewSearch = '';

    public bool $catalogPreview = false;

    public ?int $serviceId = null;

    public ?int $quantity = null;

    public string $link = '';

    public bool $acknowledged = false;

    public bool $confirming = false;

    public string $key = '';

    public ?string $shownTotal = null;

    public ?string $error = null;

    public function mount(): void
    {
        $this->key = (string) Str::uuid();
        $this->catalogPreview = app()->environment('local') && request()->boolean('boost_preview');
    }

    public function updatedPreviewSearch(): void
    {
        $this->resetPage();
    }

    /** @return Collection<int, object> only Boost services a customer may buy right now */
    #[Computed]
    public function services(): Collection
    {
        if ($this->platform === '' || $this->type === '') {
            return collect();
        }

        return app(BoostCatalog::class)->services($this->platform, $this->type);
    }

    /** @return LengthAwarePaginator<int, object> imported mappings visible only in local preview mode */
    #[Computed]
    public function previewMappings(): LengthAwarePaginator
    {
        $search = mb_substr(trim($this->previewSearch), 0, 100);

        return DB::table('provider_service_mappings as m')
            ->join('providers as p', 'p.id', '=', 'm.provider_id')
            ->where('m.capability', (string) config('boost.capability', 'social_engagement'))
            ->where('m.country_code', '*')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('m.provider_service_name', 'like', "%{$search}%")
                    ->orWhere('m.provider_product_code', 'like', "%{$search}%")
                    ->orWhere('m.platform', 'like', "%{$search}%")
                    ->orWhere('m.service_type', 'like', "%{$search}%")
                    ->orWhere('p.name', 'like', "%{$search}%");
            }))
            ->orderBy('p.name')
            ->orderBy('m.platform')
            ->orderBy('m.service_type')
            ->orderBy('m.provider_service_name')
            ->orderBy('m.id')
            ->select([
                'm.id', 'p.name as provider_name', 'p.slug as provider_slug', 'm.provider_product_code',
                'm.provider_service_name', 'm.platform', 'm.service_type', 'm.min_quantity', 'm.max_quantity',
                'm.provider_cost', 'm.cost_per_units', 'm.currency_code', 'm.refill_supported', 'm.cancel_supported',
                'm.policy_status', 'm.test_status', 'm.is_active',
            ])
            ->paginate(24);
    }

    public function selectPlatform(string $code): void
    {
        if (app(BoostCatalog::class)->platforms()->contains('code', $code)) {
            $this->platform = $code;
            $this->type = '';
            $this->serviceId = null;
            $this->quantity = null;
            $this->acknowledged = false;
            $this->confirming = false;
            $this->error = null;
        }
    }

    public function selectType(string $type): void
    {
        if (array_key_exists($type, app(BoostCatalog::class)->types($this->platform))) {
            $this->type = $type;
            $this->serviceId = null;
            $this->quantity = null;
            $this->acknowledged = false;
            $this->confirming = false;
            $this->error = null;
        }
    }

    public function selectService(int $id): void
    {
        $service = $this->services->firstWhere('id', $id);

        if ($service) {
            $this->serviceId = $id;
            $this->quantity = max(1, (int) $service->min_quantity);
            $this->acknowledged = false;
            $this->confirming = false;
            $this->error = null;
        }
    }

    public function review(): void
    {
        $this->error = null;

        if (! $this->acknowledged) {
            $this->error = __('Confirm that your order follows the platform rules.');

            return;
        }

        if ($this->quoteForCurrentSelection() === null) {
            $this->error = __('Choose a service and a valid quantity first.');

            return;
        }

        $quote = $this->quoteForCurrentSelection();
        $user = auth()->user();
        abort_unless($user, 403);
        $balance = app(BoostFunds::class)->available($user, $quote->currency);

        if ($balance === null || MoneyMath::decimal($balance)->isLessThan(MoneyMath::decimal($quote->total))) {
            $this->error = __('Your wallet balance is not enough to place this order.');

            return;
        }

        $this->confirming = true;
    }

    public function cancelReview(): void
    {
        $this->confirming = false;
    }

    public function place(BoostOrderService $orders): void
    {
        $this->error = null;

        if ($this->isLocalPreview()) {
            $this->error = __('This local catalogue preview is read-only. Orders are disabled.');

            return;
        }

        $user = auth()->user();
        $service = $this->selected();
        $quote = $this->quoteForCurrentSelection();

        abort_unless($user, 403);

        if (! $this->confirming || ! $this->acknowledged || $service === null || $quote === null || $this->shownTotal === null) {
            $this->error = __('Review and confirm the order details before placing your order.');

            return;
        }

        $balance = app(BoostFunds::class)->available($user, $quote->currency);

        if ($balance === null || MoneyMath::decimal($balance)->isLessThan(MoneyMath::decimal($quote->total))) {
            $this->error = __('Your wallet balance is not enough to place this order.');
            $this->confirming = false;

            return;
        }

        try {
            $order = $orders->place($user, (int) $service->id, (int) $this->quantity, trim($this->link), $this->key, $this->shownTotal, request()->ip());
        } catch (BoostOrderException $e) {
            $this->error = $e->getMessage();
            $this->confirming = false;
            $this->key = (string) Str::uuid(); // a failed attempt must never be replayed as the same order

            return;
        }

        $this->confirming = false;
        $this->redirectRoute('boost.orders.show', ['number' => $order->order_number], navigate: true);
    }

    private function selected(): ?object
    {
        if ($this->serviceId === null) {
            return null;
        }

        return $this->services->firstWhere('id', $this->serviceId);
    }

    private function quoteForCurrentSelection(): ?BoostQuote
    {
        $service = $this->selected();

        if ($service === null || (int) $this->quantity < 1) {
            return null;
        }

        try {
            return app(BoostOrderService::class)->quote((int) $service->id, (int) $this->quantity);
        } catch (BoostOrderException) {
            return null;
        }
    }

    private function isLocalPreview(): bool
    {
        return app()->environment('local') && $this->catalogPreview && app(BoostCatalog::class)->platforms()->isEmpty();
    }

    public function render()
    {
        $catalog = app(BoostCatalog::class);
        $platforms = $catalog->platforms();
        $services = $this->services;
        $previewMode = app()->environment('local') && $this->catalogPreview && $platforms->isEmpty();
        $previewMappings = $previewMode ? $this->previewMappings : null;
        $types = $this->platform !== '' ? $catalog->types($this->platform) : [];
        $list = $services;
        $selected = $this->selected();
        $quote = $this->quoteForCurrentSelection();
        $quoteError = null;

        if ($selected !== null && (int) $this->quantity > 0 && $quote === null) {
            $quoteError = __('This service or quantity is no longer available. Choose another option or quantity.');
        }

        $this->shownTotal = $quote instanceof BoostQuote ? $quote->total : null;
        $balance = null;

        if ($quote instanceof BoostQuote && auth()->user()) {
            $balance = app(BoostFunds::class)->available(auth()->user(), $quote->currency);
        }
        $enough = $quote instanceof BoostQuote && $balance !== null
            && MoneyMath::decimal($balance)->isGreaterThanOrEqualTo(MoneyMath::decimal($quote->total));
        $deficit = $quote instanceof BoostQuote && $balance !== null && ! $enough
            ? (string) MoneyMath::decimal($quote->total)->minus(MoneyMath::decimal($balance))
            : null;

        return view('livewire.boost.boost-new', [
            'platforms' => $platforms, 'types' => $types, 'list' => $list, 'selected' => $selected,
            'quote' => $quote, 'quoteError' => $quoteError, 'balance' => $balance,
            'enough' => $enough, 'deficit' => $deficit,
            'closed' => app(BoostGate::class)->reason(), 'previewMode' => $previewMode,
            'previewMappings' => $previewMappings,
            'serviceTypes' => $types,
        ])->layout((string) config('boost.layout', 'layouts::app'), ['title' => __('Social media boosting')]);
    }
}
