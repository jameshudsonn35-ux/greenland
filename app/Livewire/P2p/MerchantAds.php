<?php

namespace App\Livewire\P2p;

use App\Enums\P2pMerchantStatus;
use App\Enums\P2pOrderStatus;
use App\Exceptions\P2pTradeException;
use App\Models\Currency;
use App\Models\P2pAd;
use App\Models\P2pAsset;
use App\Models\P2pMerchant;
use App\Models\P2pOrder;
use App\Models\User;
use App\Services\P2p\P2pAdService;
use App\Services\P2p\P2pGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.app', ['title' => 'Sell crypto'])]
class MerchantAds extends Component
{
    use WithPagination;

    public string $assetId = '';

    public string $assetNetworkId = '';

    public string $fiatCurrency = '';

    public string $price = '';

    public string $totalQuantity = '';

    public string $minimumFiat = '';

    public string $maximumFiat = '';

    public string $fulfilMinutes = '30';

    public string $terms = '';

    public bool $requireVerifiedBuyer = false;

    public function mount(): void
    {
        $seller = auth()->user();

        if (! $seller instanceof User) {
            abort(403);
        }

        if (! $seller->p2pMerchant()->exists()) {
            $this->redirectRoute('merchant.p2p.profile', navigate: true);

            return;
        }

        $asset = $this->activeAssets()->first();
        $this->assetId = $asset !== null ? (string) $asset->getKey() : '';
        $this->assetNetworkId = (string) ($asset?->assetNetworks->first()?->getKey() ?? '');
        $this->fiatCurrency = Currency::query()
            ->where('is_active', true)
            ->whereHas('settings', fn ($query) => $query
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('enabled_for_seller_earnings', true)
                ->where('in_maintenance', false))
            ->where('code', 'NGN')
            ->value('code') ?? '';
    }

    public function updatedAssetId(): void
    {
        $asset = $this->activeAssets()->firstWhere('id', (int) $this->assetId);
        $this->assetNetworkId = (string) ($asset?->assetNetworks->first()?->getKey() ?? '');
    }

    public function createAd(P2pAdService $ads): void
    {
        $this->resetErrorBag();

        $data = $this->validate([
            'assetId' => ['required', 'integer', 'min:1'],
            'assetNetworkId' => ['required', 'integer', 'min:1'],
            'fiatCurrency' => ['required', 'string', 'size:3'],
            'price' => ['required', 'string', 'max:40'],
            'totalQuantity' => ['required', 'string', 'max:40'],
            'minimumFiat' => ['required', 'string', 'max:40'],
            'maximumFiat' => ['required', 'string', 'max:40'],
            'fulfilMinutes' => ['required', 'integer', 'in:5,10,15,20,30,60,120'],
            'terms' => ['nullable', 'string', 'max:1000'],
            'requireVerifiedBuyer' => ['boolean'],
        ]);

        $seller = auth()->user();

        if (! $seller instanceof User) {
            abort(403);
        }

        try {
            $ads->create($seller, [
                'asset_id' => (int) $data['assetId'],
                'asset_network_id' => (int) $data['assetNetworkId'],
                'fiat_currency' => strtoupper($data['fiatCurrency']),
                'price' => trim($data['price']),
                'total_qty' => trim($data['totalQuantity']),
                'min_fiat_amount' => trim($data['minimumFiat']),
                'max_fiat_amount' => trim($data['maximumFiat']),
                'fulfil_minutes' => (int) $data['fulfilMinutes'],
                'terms' => trim((string) ($data['terms'] ?? '')) ?: null,
                'require_verified_buyer' => (bool) ($data['requireVerifiedBuyer'] ?? false),
            ]);
        } catch (P2pTradeException $exception) {
            $this->addError('ad', $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('ad', __('The offer was not published. Please try again.'));

            return;
        }

        $this->dispatch('toast', type: 'success', message: __('Your sell offer is live.'));
        $this->reset(['price', 'totalQuantity', 'minimumFiat', 'maximumFiat', 'terms', 'requireVerifiedBuyer']);
        $this->fulfilMinutes = '30';
        $this->resetPage();
    }

    public function updateStatus(int $adId, string $status, P2pAdService $ads): void
    {
        $this->resetErrorBag('status');
        $seller = auth()->user();

        if (! $seller instanceof User) {
            abort(403);
        }

        try {
            $ads->setStatus($seller, $adId, $status);
            $this->dispatch('toast', type: 'success', message: __('Offer status updated.'));
        } catch (P2pTradeException $exception) {
            $this->addError('status', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('status', __('The offer status was not changed. Please try again.'));
        }
    }

    public function render(P2pGate $gate, P2pAdService $adService): View
    {
        $merchant = P2pMerchant::query()->where('user_id', auth()->id())->first();
        $seller = auth()->user();
        $assets = $this->activeAssets();
        $hasPaidP2pListingsAccess = $seller instanceof User
            && $adService->hasPaidP2pListingsAccess($seller);
        $selectedAsset = $assets->firstWhere('id', (int) $this->assetId);
        $currencies = Currency::query()
            ->where('is_active', true)
            ->whereHas('settings', fn ($query) => $query
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('enabled_for_seller_earnings', true)
                ->where('in_maintenance', false))
            ->orderBy('sort_order')
            ->get(['code', 'decimal_places']);
        $adQuery = P2pAd::query()
            ->where('user_id', auth()->id());
        $adCounts = (clone $adQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $ads = (clone $adQuery)
            ->with(['asset', 'network'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);
        $orderQuery = P2pOrder::query()->where('merchant_id', auth()->id());
        $orderCounts = (clone $orderQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $incomingOrders = (clone $orderQuery)
            ->with(['asset', 'network', 'buyer:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
        $fiatDecimals = Currency::query()
            ->whereIn('code', $incomingOrders->pluck('fiat_currency')->unique())
            ->pluck('decimal_places', 'code')
            ->all();

        return view('livewire.p2p.merchant-ads', [
            'merchant' => $merchant,
            'assets' => $assets,
            'selectedAsset' => $selectedAsset,
            'currencies' => $currencies,
            'ads' => $ads,
            'activeAdCount' => (int) $adCounts->get('active', 0),
            'totalAdCount' => (int) $adCounts->sum(),
            'openOrderCount' => collect(P2pOrderStatus::openValues())
                ->sum(fn (string $status): int => (int) $orderCounts->get($status, 0)),
            'incomingOrders' => $incomingOrders,
            'fiatDecimals' => $fiatDecimals,
            'hasPaidP2pListingsAccess' => $hasPaidP2pListingsAccess,
            'canPost' => $merchant?->status === P2pMerchantStatus::Approved
                && $merchant->terms_accepted_at !== null
                && $hasPaidP2pListingsAccess
                && $gate->tradingIsOpen()
                && $assets->isNotEmpty()
                && $currencies->isNotEmpty(),
        ]);
    }

    /**
     * @return Collection<int, P2pAsset>
     */
    /** @return Collection<int, P2pAsset> */
    private function activeAssets(): Collection
    {
        return P2pAsset::query()
            ->where('is_active', true)
            ->whereHas('assetNetworks', fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('network', fn ($network) => $network->where('is_active', true)))
            ->with(['assetNetworks' => fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('network', fn ($network) => $network->where('is_active', true))
                ->with('network')])
            ->orderBy('sort_order')
            ->get();
    }
}
