<?php

namespace App\Livewire\P2p;

use App\Exceptions\P2pTradeException;
use App\Models\Currency;
use App\Models\P2pAd;
use App\Models\P2pAsset;
use App\Models\P2pNetwork;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\P2p\P2pCatalog;
use App\Services\P2p\P2pGate;
use App\Services\P2p\P2pOrderService;
use App\Support\P2p\P2pFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class OfferBoard extends Component
{
    use WithPagination;

    #[Url(as: 'mode', except: 'buy')]
    public string $mode = 'buy';

    #[Url(as: 'asset')]
    public ?string $asset = null;

    #[Url(as: 'fiat')]
    public ?string $fiat = null;

    #[Url(as: 'network')]
    public ?string $network = null;

    #[Url(as: 'amount')]
    public ?string $amount = null;

    #[Url(as: 'rate')]
    public string $minRate = '';

    #[Url(as: 'trades')]
    public string $minTrades = '';

    #[Url(as: 'sort')]
    public string $sort = 'price';

    public string $picker = '';

    public string $pickerSearch = '';

    public ?string $buyReference = null;

    public string $amountMode = 'fiat';

    public string $amountIn = '';

    public string $receiveAddress = '';

    public bool $confirmedNetwork = false;

    public bool $confirmedTerms = false;

    public string $idempotencyKey = '';

    public function mount(): void
    {
        $this->guard();
        $filters = $this->filters();
        $this->asset = $filters->asset;
        $this->fiat = $filters->fiat;
        $this->mode = 'buy';
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['asset', 'fiat', 'network', 'amount', 'minRate', 'minTrades', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function openPicker(string $picker): void
    {
        $this->picker = in_array($picker, ['asset', 'fiat', 'network'], true) ? $picker : '';
        $this->pickerSearch = '';
    }

    public function closePicker(): void
    {
        $this->picker = '';
        $this->pickerSearch = '';
    }

    public function selectPickerOption(string $value): void
    {
        if ($this->picker === 'asset') {
            $asset = $this->activeAssets()->firstWhere('symbol', strtoupper($value));

            if ($asset === null) {
                return;
            }

            $this->asset = $asset->symbol;
            $this->network = null;
            $fiats = $this->activeFiats();

            if ($fiats !== [] && ! in_array($this->fiat, $fiats, true)) {
                $this->fiat = $fiats[0];
            }
        } elseif ($this->picker === 'fiat') {
            $currency = strtoupper($value);

            if (! in_array($currency, $this->activeFiats(), true)) {
                return;
            }

            $this->fiat = $currency;
            $this->network = null;
        } elseif ($this->picker === 'network') {
            $asset = $this->activeAssets()->firstWhere('symbol', $this->filters()->asset);
            $network = $this->activeNetworks($asset)->firstWhere('code', strtoupper($value));

            if ($network === null) {
                return;
            }

            $this->network = $network->code;
        } else {
            return;
        }

        $this->closePicker();
        $this->resetPage();
    }

    public function setNetwork(?string $code): void
    {
        if ($code === null) {
            $this->network = null;
        } else {
            $asset = $this->activeAssets()->firstWhere('symbol', $this->filters()->asset);
            $network = $this->activeNetworks($asset)->firstWhere('code', strtoupper($code));
            $this->network = $network?->code;
        }

        $this->closePicker();
        $this->resetPage();
    }

    public function setMinRate(string $rate): void
    {
        $this->minRate = in_array($rate, ['90', '95', '98'], true) ? $rate : '';
        $this->resetPage();
    }

    public function setMinTrades(string $trades): void
    {
        $this->minTrades = in_array($trades, ['10', '50', '100', '500'], true) ? $trades : '';
        $this->resetPage();
    }

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['price', 'rate', 'trades'], true) ? $sort : 'price';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['network', 'amount', 'minRate', 'minTrades']);
        $this->sort = 'price';
        $this->resetPage();
    }

    public function openBuy(string $reference, P2pGate $gate): void
    {
        if (! auth()->check()) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        if (! $gate->tradingIsOpen()) {
            $this->dispatch('toast', type: 'error', message: __('P2P trading is not available right now.'));

            return;
        }

        $ad = P2pAd::query()->where('reference', $reference)->where('status', 'active')->first();

        if ($ad === null) {
            $this->dispatch('toast', type: 'error', message: __('This offer is no longer available.'));

            return;
        }

        if ((int) $ad->user_id === (int) auth()->id()) {
            $this->dispatch('toast', type: 'error', message: __('You cannot place an order on your own offer.'));

            return;
        }

        $this->reset(['amountIn', 'receiveAddress', 'confirmedNetwork', 'confirmedTerms']);
        $this->resetErrorBag();
        $this->amountMode = 'fiat';
        $this->idempotencyKey = (string) Str::uuid();
        $this->buyReference = $reference;
    }

    public function closeBuy(): void
    {
        $this->reset(['buyReference', 'amountIn', 'receiveAddress', 'confirmedNetwork', 'confirmedTerms', 'idempotencyKey']);
        $this->resetErrorBag();
    }

    public function setAmountMode(string $mode): void
    {
        $this->amountMode = $mode === 'qty' ? 'qty' : 'fiat';
        $this->amountIn = '';
        $this->resetErrorBag('amountIn');
    }

    public function placeOrder(P2pOrderService $orders): mixed
    {
        $buyer = auth()->user();

        if (! $buyer instanceof User) {
            $this->redirectRoute('login', navigate: true);

            return null;
        }

        $this->resetErrorBag('order');
        $this->validate([
            'buyReference' => ['required', 'string', 'max:20'],
            'amountIn' => ['required', 'string', 'max:40'],
            'receiveAddress' => ['required', 'string', 'max:128'],
            'confirmedNetwork' => ['accepted'],
            'confirmedTerms' => ['accepted'],
        ], [
            'confirmedNetwork.accepted' => __('Please confirm the network before continuing.'),
            'confirmedTerms.accepted' => __('Please confirm that you understand the transfer and hold terms.'),
        ]);

        try {
            $order = $orders->create(
                $buyer,
                $this->buyReference,
                $this->amountMode,
                $this->amountIn,
                $this->receiveAddress,
                $this->idempotencyKey,
            );
        } catch (P2pTradeException|CheckoutException $exception) {
            $this->addError('order', $exception->getMessage());

            return null;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('order', __('The order was not placed. Please try again.'));

            return null;
        }

        $this->redirectRoute('p2p.order', ['reference' => $order->reference], navigate: true);

        return null;
    }

    public function render(P2pCatalog $catalog, P2pGate $gate, P2pOrderService $orders): View
    {
        $this->guard();

        $assets = $this->activeAssets();
        $filters = $this->filters($assets);
        $offers = $filters->mode === 'buy'
            ? $catalog->board(
                $filters,
                (int) setting('p2p.per_page', 12),
                $this->getPage(),
                auth()->id() !== null ? (int) auth()->id() : null,
            )
            : null;
        $buy = $this->buyReference !== null && $gate->tradingIsOpen()
            ? P2pAd::query()
                ->with(['asset', 'network', 'merchant', 'assetNetwork'])
                ->where('reference', $this->buyReference)
                ->where('status', 'active')
                ->where('user_id', '!=', auth()->id() ?? 0)
                ->first()
            : null;
        $calculation = $buy !== null
            ? $orders->quote($buy, $this->amountMode, $this->amountIn)
            : null;
        $buyFiatDecimals = $buy !== null
            ? (int) Currency::query()->where('code', $buy->fiat_currency)->value('decimal_places')
            : 2;

        $selectedAsset = $assets->firstWhere('symbol', $filters->asset);
        $fiatOptions = array_values(array_unique($this->activeFiats()));
        $search = mb_strtolower(trim($this->pickerSearch));
        $assetChoices = $assets->filter(fn (P2pAsset $asset): bool => $search === ''
            || str_contains(mb_strtolower($asset->symbol.' '.$asset->name), $search))->values();
        $fiatCurrencies = Currency::query()
            ->whereIn('code', $fiatOptions)
            ->orderBy('sort_order')
            ->get(['code', 'name', 'glyph']);
        $fiatChoices = $fiatCurrencies->filter(fn (Currency $currency): bool => $search === ''
            || str_contains(mb_strtolower($currency->code.' '.$currency->name), $search))->values();
        $selectedFiat = $fiatCurrencies->firstWhere('code', $filters->fiat);
        $networkChoices = $this->activeNetworks($selectedAsset)
            ->filter(fn (P2pNetwork $network): bool => $search === ''
                || str_contains(mb_strtolower($network->code.' '.$network->name), $search))
            ->values();
        $selectedNetworkName = $networkChoices->firstWhere('code', $filters->network)?->name ?? $filters->network;

        return view('livewire.p2p.offer-board', [
            'filters' => $filters,
            'assets' => $assets,
            'selectedAsset' => $selectedAsset,
            'assetChoices' => $assetChoices,
            'fiatChoices' => $fiatChoices,
            'selectedFiat' => $selectedFiat,
            'networkChoices' => $networkChoices,
            'selectedNetworkName' => $selectedNetworkName,
            'offers' => $offers,
            'canTrade' => $gate->tradingIsOpen(),
            'buy' => $buy,
            'calculation' => $calculation,
            'buyFiatDecimals' => $buyFiatDecimals,
            'filtered' => trim((string) $this->network.(string) $this->amount.$this->minRate.$this->minTrades) !== ''
                || $this->sort !== 'price',
        ]);
    }

    /**
     * @return Collection<int, P2pAsset>
     */
    private function activeAssets(): Collection
    {
        return P2pAsset::query()
            ->where('is_active', true)
            ->whereHas('assetNetworks', fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('network', fn ($network) => $network->where('is_active', true)))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return list<string>
     */
    private function activeFiats(): array
    {
        return Currency::query()
            ->where('is_active', true)
            ->whereHas('settings', fn ($query) => $query
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('enabled_for_seller_earnings', true)
                ->where('in_maintenance', false))
            ->orderBy('sort_order')
            ->pluck('code')
            ->map(fn (string $code): string => strtoupper($code))
            ->all();
    }

    /**
     * @return Collection<int, P2pNetwork>
     */
    private function activeNetworks(?P2pAsset $asset): Collection
    {
        if ($asset === null || ! $asset->is_active) {
            return new Collection;
        }

        return P2pNetwork::query()
            ->where('is_active', true)
            ->whereHas('assetNetworks', fn ($query) => $query
                ->where('p2p_asset_id', $asset->getKey())
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->get();
    }

    private function filters(?Collection $activeAssets = null): P2pFilters
    {
        $activeAssets ??= $this->activeAssets();
        $defaultAsset = strtoupper((string) setting('p2p.default_asset', 'USDT'));

        if ($activeAssets->isNotEmpty() && $activeAssets->firstWhere('symbol', $defaultAsset) === null) {
            $defaultAsset = (string) $activeAssets->first()->symbol;
        }

        $input = [
            'mode' => 'buy',
            'asset' => $this->asset,
            'fiat' => $this->fiat,
            'network' => $this->network,
            'amount' => $this->amount,
            'minRate' => $this->minRate,
            'minTrades' => $this->minTrades,
            'sort' => $this->sort,
        ];
        $filters = P2pFilters::sanitize($input, $defaultAsset, (string) setting('p2p.default_fiat', 'NGN'));

        if ($activeAssets->isNotEmpty() && $activeAssets->firstWhere('symbol', $filters->asset) === null) {
            $this->asset = $defaultAsset;
            $input['asset'] = $defaultAsset;
            $filters = P2pFilters::sanitize($input, $defaultAsset, (string) setting('p2p.default_fiat', 'NGN'));
        }

        return $filters;
    }

    private function guard(): void
    {
        abort_unless(setting_bool('p2p.enabled', false), 404);
    }
}
