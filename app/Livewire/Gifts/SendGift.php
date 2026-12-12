<?php

declare(strict_types=1);

namespace App\Livewire\Gifts;

use App\Enums\WalletAccountType;
use App\Models\Gift;
use App\Models\User;
use App\Services\Gifts\GiftLocationCatalog;
use App\Services\Gifts\GiftOrderService;
use App\Services\Gifts\GiftPricing;
use App\Services\Gifts\GiftQuote;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Gifts\GiftRecipient;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class SendGift extends Component
{
    #[Locked]
    public ?int $giftId = null;

    #[Locked]
    public string $idempotencyKey = '';

    #[Locked]
    public ?string $placedOrderNumber = null;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public int $step = 1;

    public int $quantity = 1;

    /** @var array<int|string, int|string> */
    public array $selection = [];

    public string $recipient_name = '';

    public string $recipient_phone = '';

    public string $country_code = '';

    public string $stateId = '';

    public string $state = '';

    public string $cityId = '';

    public string $city = '';

    public string $postal_code = '';

    public string $address_line = '';

    public string $delivery_date = '';

    public string $from_name = '';

    public string $card_message = '';

    public string $instructions = '';

    protected GiftPricing $pricing;

    protected GiftLocationCatalog $locations;

    protected GiftRecipient $recipients;

    protected WalletLedgerPostingService $wallet;

    protected OrderPaymentHandler $payments;

    public function boot(
        GiftPricing $pricing,
        GiftLocationCatalog $locations,
        GiftRecipient $recipients,
        WalletLedgerPostingService $wallet,
        OrderPaymentHandler $payments,
    ): void {
        $this->pricing = $pricing;
        $this->locations = $locations;
        $this->recipients = $recipients;
        $this->wallet = $wallet;
        $this->payments = $payments;
    }

    #[On('open-gift')]
    public function openGift(int $giftId): void
    {
        $user = $this->user();
        $gift = Gift::query()
            ->purchasable()
            ->with(['category', 'images', 'optionGroups.values'])
            ->find($giftId);

        if ($gift === null) {
            $this->dispatch('toast', type: 'error', message: __('This gift is no longer available.'));

            return;
        }

        $this->resetForm();
        $this->giftId = (int) $gift->getKey();
        $this->from_name = (string) $user->name;
        $this->idempotencyKey = (string) Str::uuid();
        $this->open = true;

        foreach ($gift->optionGroups as $group) {
            $default = $group->values->first(fn ($value): bool => $value->is_available && $value->is_default)
                ?? ($group->is_required ? $group->values->first(fn ($value): bool => $value->is_available) : null);

            if ($default !== null) {
                $this->selection[$group->getKey()] = (int) $default->getKey();
            }
        }

        $defaultCountry = strtoupper(trim((string) $user->country_code));

        if ($defaultCountry !== ''
            && $gift->deliversTo($defaultCountry)
            && $this->locations->countries($gift)->contains('code', $defaultCountry)) {
            $this->country_code = $defaultCountry;
        }
    }

    public function close(): void
    {
        $this->resetForm();
        $this->open = false;
        $this->giftId = null;
    }

    public function viewOrders(): void
    {
        $reference = $this->placedOrderNumber;
        $this->close();
        $this->dispatch('show-gift-orders', reference: $reference);
    }

    public function selectOption(int $groupId, int $valueId): void
    {
        $gift = $this->currentGift();
        $group = $gift->optionGroups()->whereKey($groupId)->firstOrFail();
        $value = $group->values()->whereKey($valueId)->where('is_available', true)->firstOrFail();

        $this->selection[$group->getKey()] = (int) $value->getKey();
        $this->resetErrorBag('selection');
    }

    public function incrementQty(): void
    {
        $gift = $this->currentGift();
        $max = max(1, (int) $gift->max_per_order);

        if ($gift->stock_quantity !== null) {
            $max = min($max, max(1, (int) $gift->stock_quantity));
        }

        $this->quantity = min($this->quantity + 1, $max);
    }

    public function decrementQty(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    public function next(): void
    {
        $this->resetErrorBag();

        if ($this->step === 1) {
            try {
                $this->buildQuote();
            } catch (CheckoutException $exception) {
                $this->addError('selection', $exception->getMessage());

                return;
            }

            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            $gift = $this->currentGift();
            $this->validate(
                $this->recipients->rules($gift),
                $this->recipients->messages($gift),
                $this->recipients->attributes(),
            );

            $this->recipients->validate($gift, $this->recipientPayload());
            $this->buildQuote(strtoupper($this->country_code));
            $this->step = 3;
        }
    }

    public function back(): void
    {
        $this->resetErrorBag();
        $this->step = max(1, min($this->step, 3) - 1);
    }

    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step < $this->step && $this->step < 4) {
            $this->step = $step;
        }
    }

    public function updatedCountryCode(): void
    {
        $this->country_code = strtoupper(trim($this->country_code));
        $this->stateId = '';
        $this->state = '';
        $this->cityId = '';
        $this->city = '';
        $this->resetErrorBag(['country_code', 'state', 'city']);
    }

    public function updatedStateId(string $value): void
    {
        $state = $this->locations->state($this->country_code, $value);
        $this->stateId = $state['id'] ?? '';
        $this->state = $state['name'] ?? '';
        $this->cityId = '';
        $this->city = '';
        $this->resetErrorBag(['state', 'city']);
    }

    public function updatedCityId(string $value): void
    {
        $city = $this->locations->city($this->country_code, $this->stateId, $value);
        $this->cityId = $city['id'] ?? '';
        $this->city = $city['name'] ?? '';
        $this->resetErrorBag('city');
    }

    public function placeOrder(GiftOrderService $orders): void
    {
        if (! $this->open || $this->giftId === null || $this->step !== 3) {
            return;
        }

        $user = $this->user();
        $this->resetErrorBag();

        try {
            $order = $orders->place(
                $user,
                $this->giftId,
                $this->quantity,
                $this->selection,
                $this->recipientPayload(),
                $this->idempotencyKey,
            );
        } catch (CheckoutException $exception) {
            $this->addError('order', $exception->getMessage());

            return;
        }

        $this->placedOrderNumber = $order->order_number;
        $this->step = 4;
        $this->dispatch('gift-order-placed');
        $this->dispatch('notifications-updated');
        $this->dispatch('wallet-updated');
    }

    public function render(): View
    {
        if (! $this->open || $this->giftId === null) {
            return view('livewire.gifts.send-gift', ['gift' => null]);
        }

        $gift = Gift::query()
            ->with(['category', 'images', 'optionGroups.values'])
            ->find($this->giftId);

        if ($gift === null) {
            return view('livewire.gifts.send-gift', ['gift' => null]);
        }

        $countryCode = $this->step >= 2 && $this->country_code !== ''
            ? strtoupper($this->country_code)
            : null;
        $selectedCountryCode = strtoupper(trim($this->country_code));
        $quote = null;
        $quoteError = null;

        try {
            $quote = $this->buildQuote($countryCode);
        } catch (CheckoutException $exception) {
            $quoteError = $exception->getMessage();
        } catch (ValidationException $exception) {
            $quoteError = $exception->errors()['country_code'][0] ?? $exception->getMessage();

            try {
                $quote = $this->buildQuote();
            } catch (CheckoutException $quoteException) {
                $quoteError = $quoteException->getMessage();
            }
        }

        $user = $this->user();
        $balance = $this->wallet->userAccount($user, WalletAccountType::UserAvailable, $gift->currency_code);

        return view('livewire.gifts.send-gift', [
            'gift' => $gift,
            'quote' => $quote,
            'quoteError' => $quoteError,
            'countries' => $this->locations->countries($gift),
            'states' => $selectedCountryCode !== '' ? $this->locations->states($selectedCountryCode) : collect(),
            'cities' => $selectedCountryCode !== '' && $this->stateId !== ''
                ? $this->locations->cities($selectedCountryCode, $this->stateId)
                : collect(),
            'imageUrls' => $gift->imageUrls(),
            'balance' => (string) ($balance?->ledger_balance ?? '0'),
            'checkoutAvailable' => $this->payments->isAvailable() && setting_bool('payments.checkout_enabled', false),
            'minDate' => now()->addDays(max(0, (int) $gift->delivery_min_days))->toDateString(),
            'maxDate' => now()->addDays(120)->toDateString(),
        ]);
    }

    private function currentGift(): Gift
    {
        abort_unless($this->open && $this->giftId !== null, 404);

        return Gift::query()
            ->with(['category', 'images', 'optionGroups.values'])
            ->findOrFail($this->giftId);
    }

    private function buildQuote(?string $countryCode = null): GiftQuote
    {
        return $this->pricing->quote(
            $this->currentGift(),
            $this->quantity,
            $this->selection,
            $countryCode,
        );
    }

    /**
     * @return array<string, string>
     */
    private function recipientPayload(): array
    {
        return [
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'country_code' => $this->country_code,
            'state' => $this->state,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'address_line' => $this->address_line,
            'delivery_date' => $this->delivery_date,
            'from_name' => $this->from_name,
            'card_message' => $this->card_message,
            'instructions' => $this->instructions,
        ];
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function resetForm(): void
    {
        $this->reset([
            'giftId',
            'idempotencyKey',
            'placedOrderNumber',
            'step',
            'quantity',
            'selection',
            'recipient_name',
            'recipient_phone',
            'country_code',
            'stateId',
            'state',
            'cityId',
            'city',
            'postal_code',
            'address_line',
            'delivery_date',
            'from_name',
            'card_message',
            'instructions',
        ]);
        $this->resetValidation();
    }
}
