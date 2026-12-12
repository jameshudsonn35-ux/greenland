<?php

declare(strict_types=1);

namespace App\Livewire\Premium;

use App\Enums\WalletAccountType;
use App\Models\Country;
use App\Models\CurrencySetting;
use App\Models\PremiumPlan;
use App\Models\PremiumService;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Premium\PremiumOrderService;
use App\Services\Premium\PremiumPricing;
use App\Support\Premium\RecipientSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class Checkout extends Component
{
    #[Locked]
    public ?int $serviceId = null;

    #[Locked]
    public ?int $planId = null;

    #[Locked]
    public string $idempotencyKey = '';

    #[Locked]
    public ?string $placedOrderNumber = null;

    public bool $open = false;

    public int $step = 1;

    public int $quantity = 1;

    /** @var array<string, string> */
    public array $recipient = [];

    public string $region = '';

    /** @var array<int, bool> */
    public array $checks = [];

    public bool $confirmed = false;

    public string $note = '';

    #[On('open-premium')]
    public function openService(int $serviceId, ?int $planId = null): void
    {
        $service = $this->findPurchasableService($serviceId);
        $plans = $service ? $this->buyablePlans($service) : collect();

        if (! $service || $plans->isEmpty()) {
            $this->dispatch('toast', type: 'error', message: __('This subscription is not available right now.'));

            return;
        }

        $this->resetForm();
        $this->serviceId = (int) $service->getKey();
        $this->selectPlanId($planId && $plans->contains('id', $planId) ? $planId : (int) $plans->first()->getKey());
        $this->idempotencyKey = (string) Str::uuid();
        $this->open = true;
    }

    public function choosePlan(int $planId): void
    {
        if ($this->step !== 1 || ! $this->buyablePlans($this->service())->contains('id', $planId)) {
            return;
        }

        $this->selectPlanId($planId);
        $this->resetErrorBag();
    }

    public function incrementQty(): void
    {
        $this->quantity = min($this->quantity + 1, max(1, (int) $this->plan()?->max_quantity));
    }

    public function decrementQty(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    public function next(PremiumOrderService $orders): void
    {
        $this->resetErrorBag();

        if ($this->step === 1) {
            try {
                $orders->quote((int) $this->planId, $this->quantity);
            } catch (CheckoutException $exception) {
                $this->addError('plan', $exception->getMessage());

                return;
            }

            $this->step = 2;

            return;
        }

        if ($this->step !== 2) {
            return;
        }

        RecipientSchema::validate($this->plan(), ['recipient' => $this->recipient, 'region' => $this->region]);
        $needed = count($this->guide()['checklist']);
        $ticked = $needed === 0 ? 0 : collect(range(0, $needed - 1))->filter(fn (int $index): bool => ! empty($this->checks[$index]))->count();

        if ($needed > 0 && $ticked < $needed) {
            $this->addError('checks', __('Please confirm each activation checklist item.'));

            return;
        }

        $this->step = 3;
    }

    public function back(): void
    {
        $this->resetErrorBag();
        $this->confirmed = false;
        $this->step = max(1, min($this->step, 3) - 1);
    }

    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step < $this->step && $this->step < 4) {
            $this->confirmed = false;
            $this->step = $step;
        }
    }

    public function placeOrder(PremiumOrderService $orders): void
    {
        $buyer = auth()->user();

        if (! $this->open || ! $buyer instanceof User || ! $this->planId || $this->step !== 3) {
            return;
        }

        try {
            $order = $orders->place(
                buyer: $buyer,
                planId: $this->planId,
                quantity: $this->quantity,
                input: ['recipient' => $this->recipient, 'region' => $this->region],
                detailsConfirmed: $this->confirmed,
                idempotencyKey: $this->idempotencyKey,
                note: $this->note !== '' ? $this->note : null,
            );
        } catch (CheckoutException $exception) {
            $this->addError('order', $exception->getMessage());

            return;
        }

        $this->placedOrderNumber = $order->orderItem?->order?->order_number;
        $this->step = 4;
        $this->dispatch('notifications-updated');
        $this->dispatch('wallet-updated');
    }

    public function close(): void
    {
        $this->resetForm();
        $this->open = false;
        $this->serviceId = null;
    }

    public function viewOrders(): void
    {
        $reference = $this->placedOrderNumber;
        $this->close();
        $this->dispatch('show-premium-orders', reference: $reference);
    }

    public function render(PremiumPricing $pricing, OrderPaymentHandler $payments): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $service = $this->open ? $this->service() : null;
        $plan = $service ? $this->plan() : null;
        $quote = null;
        $quoteError = null;
        $balance = '0';
        $checkoutAvailable = false;
        $regions = [];

        if ($plan !== null) {
            try {
                $quote = $pricing->quote($plan, $this->quantity);
            } catch (CheckoutException $exception) {
                $quoteError = $exception->getMessage();
            }

            $balance = (string) (WalletAccount::query()
                ->where('owner_type', $user->getMorphClass())
                ->where('owner_id', $user->getKey())
                ->where('type', WalletAccountType::UserAvailable->value)
                ->where('currency_code', strtoupper((string) $plan->currency_code))
                ->value('ledger_balance') ?? '0');

            $currencySetting = CurrencySetting::query()
                ->where('currency_code', strtoupper((string) $plan->currency_code))
                ->whereHas('currency', fn ($query) => $query->where('is_active', true))
                ->first();
            $checkoutAvailable = setting_bool('payments.checkout_enabled', false)
                && $payments->isAvailable()
                && $currencySetting?->enabled_for_checkout
                && $currencySetting?->enabled_for_refunds
                && ! $currencySetting?->in_maintenance;

            $codes = array_values(array_unique(array_map('strtoupper', (array) $plan->supported_regions)));
            $countryNames = Country::query()->whereIn('iso2', $codes)->pluck('name', 'iso2');

            foreach ($codes as $code) {
                $regions[$code] = $countryNames[$code] ?? $code;
            }
        }

        return view('livewire.premium.checkout', [
            'service' => $service,
            'plan' => $plan,
            'plans' => $service ? $this->buyablePlans($service) : collect(),
            'fields' => $plan ? RecipientSchema::fields($plan) : [],
            'guide' => $service ? $this->guide() : [],
            'regions' => $regions,
            'quote' => $quote,
            'quoteError' => $quoteError,
            'balance' => $balance,
            'checkoutAvailable' => $checkoutAvailable,
            'copy' => config('premium.copy.checkout'),
        ]);
    }

    private function findPurchasableService(int $serviceId): ?PremiumService
    {
        return PremiumService::query()
            ->purchasable()
            ->with(['category', 'plans' => fn ($query) => $query->where('is_active', true)])
            ->find($serviceId);
    }

    private function service(): ?PremiumService
    {
        return $this->serviceId ? $this->findPurchasableService($this->serviceId) : null;
    }

    private function plan(): ?PremiumPlan
    {
        return $this->service()?->plans->firstWhere('id', $this->planId);
    }

    /** @return Collection<int, PremiumPlan> */
    private function buyablePlans(?PremiumService $service): Collection
    {
        return $service?->plans
            ->filter(fn (PremiumPlan $plan): bool => $plan->isPurchasable())
            ->values() ?? collect();
    }

    /** @return array{intro: ?string, steps: list<array{title: string, body: string}>, checklist: list<string>, after_order: list<string>, warnings: list<string>} */
    private function guide(): array
    {
        return (array) $this->service()?->activation_guide + [
            'intro' => null,
            'steps' => [],
            'checklist' => [],
            'after_order' => [],
            'warnings' => [],
        ];
    }

    private function selectPlanId(int $planId): void
    {
        $this->planId = $planId;
        $this->quantity = 1;
        $old = $this->recipient;
        $this->recipient = [];

        foreach (RecipientSchema::fields($this->plan()) as $field) {
            $this->recipient[$field['key']] = (string) ($old[$field['key']] ?? '');
        }

        $this->region = '';
        $this->checks = [];
        $this->confirmed = false;
    }

    private function resetForm(): void
    {
        $this->reset([
            'planId', 'idempotencyKey', 'placedOrderNumber', 'step', 'quantity', 'recipient',
            'region', 'checks', 'confirmed', 'note',
        ]);
        $this->resetValidation();
    }
}
