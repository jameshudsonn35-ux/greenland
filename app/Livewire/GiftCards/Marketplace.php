<?php

namespace App\Livewire\GiftCards;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Exceptions\GiftCardTradeException;
use App\Models\Currency;
use App\Models\GiftCardBrand;
use App\Models\GiftCardOffer;
use App\Models\User;
use App\Services\GiftCards\GiftCardOrderService;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

final class Marketplace extends Component
{
    use WithPagination;

    public string $search = '';

    public string $brandSlug = '';

    public string $cardCurrency = '';

    public string $cardType = '';

    public string $sort = 'newest';

    public string $picker = '';

    public string $pickerSearch = '';

    public ?string $selectedOfferPublicId = null;

    public string $purchaseAmount = '';

    public string $idempotencyKey = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBrandSlug(): void
    {
        $this->resetPage();
    }

    public function updatedCardCurrency(): void
    {
        $this->resetPage();
    }

    public function updatedCardType(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['newest', 'rate', 'popular'], true)) {
            $this->sort = 'newest';
        }

        $this->resetPage();
    }

    public function openPicker(string $picker): void
    {
        $this->picker = in_array($picker, ['brand', 'currency'], true) ? $picker : '';
        $this->pickerSearch = '';
    }

    public function closePicker(): void
    {
        $this->picker = '';
        $this->pickerSearch = '';
    }

    public function selectPickerOption(string $value): void
    {
        if ($this->picker === 'brand') {
            if ($value !== '' && ! GiftCardBrand::query()->active()->where('slug', $value)->exists()) {
                return;
            }

            $this->brandSlug = $value;
        } elseif ($this->picker === 'currency') {
            $currency = strtoupper($value);

            if ($currency !== '' && ! Currency::query()->where('is_active', true)->where('code', $currency)->exists()) {
                return;
            }

            $this->cardCurrency = $currency;
        } else {
            return;
        }

        $this->closePicker();
        $this->resetPage();
    }

    public function openBuy(string $publicId): void
    {
        $offer = GiftCardOffer::query()
            ->where('public_id', $publicId)
            ->where('type', GiftCardOfferType::Sell)
            ->where('status', GiftCardOfferStatus::Active)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();

        $this->selectedOfferPublicId = $offer->public_id;
        $decimals = MoneyFormatter::currency($offer->card_currency)->decimals;
        $this->purchaseAmount = str_replace(',', '', MoneyMath::format($offer->min_amount, $decimals));
        $this->idempotencyKey = (string) Str::uuid();
        $this->resetValidation();
    }

    public function closeBuy(): void
    {
        $this->reset(['selectedOfferPublicId', 'purchaseAmount', 'idempotencyKey']);
        $this->resetValidation();
    }

    public function purchase(GiftCardOrderService $orders, OrderPaymentHandler $payments): mixed
    {
        $buyer = Auth::user();

        if (! $buyer instanceof User) {
            return $this->redirectRoute('login');
        }

        $validated = $this->validate([
            'selectedOfferPublicId' => ['required', 'string', 'size:26'],
            'purchaseAmount' => ['required', 'string', 'max:40', 'regex:/^\d{1,24}(?:\.\d{1,12})?$/'],
        ]);

        if (! $payments->isAvailable() || ! setting_bool('payments.checkout_enabled', false)) {
            $this->addError('purchaseAmount', __('Gift-card checkout is temporarily unavailable.'));

            return null;
        }

        try {
            $giftCardOrder = $orders->purchase(
                buyer: $buyer,
                publicId: $validated['selectedOfferPublicId'],
                amount: $validated['purchaseAmount'],
                idempotencyKey: $this->idempotencyKey ?: (string) Str::uuid(),
                ipAddress: request()->ip(),
            );
        } catch (GiftCardTradeException $exception) {
            $this->addError('purchaseAmount', $exception->getMessage());

            return null;
        }

        $this->idempotencyKey = '';

        return $this->redirectRoute('giftcards.order.show', [
            'uuid' => $giftCardOrder->orderItem->order->uuid,
        ]);
    }

    public function render(GiftCardOrderService $orders, OrderPaymentHandler $payments): View
    {
        $offers = GiftCardOffer::query()
            ->with(['brand', 'seller:id,name,avatar'])
            ->where('type', GiftCardOfferType::Sell)
            ->where('status', GiftCardOfferStatus::Active)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->where('available_amount', '>', 0)
            ->when(filled($this->brandSlug), fn ($query) => $query->whereHas(
                'brand',
                fn ($brand) => $brand->where('slug', $this->brandSlug),
            ))
            ->when(filled($this->cardCurrency), fn ($query) => $query->where('card_currency', strtoupper($this->cardCurrency)))
            ->when(filled($this->cardType), fn ($query) => $query->where('card_type', $this->cardType))
            ->when(filled($this->search), fn ($query) => $query->whereHas(
                'brand',
                fn ($brand) => $brand->where('name', 'like', '%'.addcslashes($this->search, '%_\\').'%'),
            ))
            ->when($this->sort === 'rate', fn ($query) => $query->orderBy('rate')->orderByDesc('id'))
            ->when($this->sort === 'popular', fn ($query) => $query->orderByDesc('completed_orders_count')->orderByDesc('id'))
            ->when($this->sort === 'newest', fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginate(12);

        $selectedOffer = $this->selectedOfferPublicId
            ? GiftCardOffer::query()->with('brand')->where('public_id', $this->selectedOfferPublicId)->first()
            : null;
        $quote = $selectedOffer !== null && filled($this->purchaseAmount)
            ? $orders->quote($selectedOffer, $this->purchaseAmount)
            : null;

        $brands = GiftCardBrand::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        $currencies = Currency::query()->where('is_active', true)->orderBy('code')->get(['code', 'name', 'glyph']);
        $pickerSearch = mb_strtolower(trim($this->pickerSearch));
        $brandChoices = $brands->filter(fn (GiftCardBrand $brand): bool => $pickerSearch === ''
            || str_contains(mb_strtolower($brand->name.' '.$brand->code), $pickerSearch))->values();
        $currencyChoices = $currencies->filter(fn (Currency $currency): bool => $pickerSearch === ''
            || str_contains(mb_strtolower($currency->code.' '.$currency->name), $pickerSearch))->values();

        return view('livewire.gift-cards.marketplace', [
            'offers' => $offers,
            'brands' => $brands,
            'currencies' => $currencies,
            'brandChoices' => $brandChoices,
            'currencyChoices' => $currencyChoices,
            'selectedOffer' => $selectedOffer,
            'quote' => $quote,
            'checkoutAvailable' => $payments->isAvailable() && setting_bool('payments.checkout_enabled', false),
        ]);
    }
}
