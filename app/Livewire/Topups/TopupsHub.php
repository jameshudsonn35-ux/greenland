<?php

namespace App\Livewire\Topups;

use App\Enums\TopupOrderStatus;
use App\Enums\TopupProductType;
use App\Models\Country;
use App\Models\TopupOrder;
use App\Models\User;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\Data\WalletOverview;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Numbers\NumberUi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Airtime & data')]
class TopupsHub extends Component
{
    use WithPagination;

    #[Computed]
    public function checkoutEnabled(): bool
    {
        return (bool) config('topups.checkout_enabled', false);
    }

    /** @return list<array{id: int, iso2: string, name: string, flag: string, dial: string}> */
    #[Computed]
    public function countries(): array
    {
        if (! $this->checkoutEnabled) {
            return [];
        }

        return Country::query()
            ->where('supports_topups', true)
            ->where('is_active', true)
            ->where('allow_checkout', true)
            ->where(fn (Builder $query): Builder => $query->whereNull('risk_level')->orWhere('risk_level', '!=', 'blocked'))
            ->whereHas('topupOperators', fn (Builder $operators): Builder => $operators
                ->where('is_active', true)
                ->whereHas('products', fn (Builder $products): Builder => $products->sellable()))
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
            ->all();
    }

    #[Computed]
    public function walletOverview(): WalletOverview
    {
        return app(WalletReader::class)->overview($this->user());
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return TopupOrder::query()
            ->select([
                'id',
                'reference',
                'user_id',
                'topup_operator_id',
                'type',
                'recipient_masked',
                'quoted_price',
                'quote_currency',
                'receive_amount',
                'receive_currency',
                'status',
                'created_at',
            ])
            ->with('operator:id,name')
            ->where('user_id', $this->user()->getKey())
            ->latest('id')
            ->paginate((int) config('topups.orders_per_page', 6));
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    #[Computed]
    public function orderRows(): LengthAwarePaginator
    {
        return $this->orders->through(fn (TopupOrder $order): array => [
            'reference' => $order->reference,
            'operator' => $order->operator?->name ?? __('Mobile network'),
            'type' => $order->type === TopupProductType::Airtime ? __('Airtime') : __('Data'),
            'recipient' => $order->recipient_masked ?: '—',
            'paid' => MoneyFormatter::format($order->quoted_price, $order->quote_currency),
            'received' => MoneyFormatter::format($order->receive_amount, $order->receive_currency),
            'status' => $this->statusPresentation($order->status),
            'created' => $order->created_at?->diffForHumans() ?? '',
        ]);
    }

    public function render(): View
    {
        return view('livewire.topups.topups-hub', [
            'copy' => (array) config('topups.copy', []),
            'countries' => $this->countries,
            'wallet' => $this->walletOverview,
            'orders' => $this->orderRows,
        ]);
    }

    /** @return array{label: string, classes: string} */
    private function statusPresentation(TopupOrderStatus $status): array
    {
        return match ($status) {
            TopupOrderStatus::Pending => ['label' => __('Queued'), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            TopupOrderStatus::Processing => ['label' => __('Processing'), 'classes' => 'border-info/25 bg-info/10 text-info'],
            TopupOrderStatus::Reconciling => ['label' => __('Checking status'), 'classes' => 'border-warning/25 bg-warning/10 text-warning'],
            TopupOrderStatus::Completed => ['label' => __('Completed'), 'classes' => 'border-success/25 bg-success/10 text-success'],
            TopupOrderStatus::Failed => ['label' => __('Failed'), 'classes' => 'border-danger/25 bg-danger/10 text-danger'],
        };
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
