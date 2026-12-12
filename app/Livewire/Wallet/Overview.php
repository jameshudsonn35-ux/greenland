<?php

namespace App\Livewire\Wallet;

use App\Enums\WalletPeriod;
use App\Enums\WalletTab;
use App\Models\User;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\Data\WalletOverview;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Wallet')]
class Overview extends Component
{
    use WithPagination;

    /** Raw URL values are never trusted: they are validated through activeTab() / activePeriod() / the reader. */
    #[Url(as: 'tab', except: 'all')]
    public string $tab = 'all';

    #[Url(as: 'period', except: 'all')]
    public string $period = 'all';

    #[Url(as: 'currency', except: '')]
    public string $currency = '';

    #[Computed]
    public function overview(): WalletOverview
    {
        return $this->reader()->overview($this->user(), $this->currency !== '' ? $this->currency : null);
    }

    #[Computed]
    public function transactions(): LengthAwarePaginator
    {
        $load = fn (int $page) => $this->reader()->history(
            $this->user(),
            $this->overview->activeCurrency,
            $this->activeTab(),
            $this->activePeriod(),
            $page,
            max(1, (int) config('greenland.wallet.per_page', 15)),
        );

        $paginator = $load(max(1, $this->getPage()));

        // The list shrank while the user was on a later page: step back to the last real page.
        if ($paginator->isEmpty() && $paginator->currentPage() > 1) {
            $this->setPage($paginator->lastPage());
            $paginator = $load($this->getPage());
        }

        return $paginator;
    }

    public function switchTab(string $value): void
    {
        $this->tab = (WalletTab::tryFrom($value) ?? WalletTab::All)->value;
        $this->resetPage();
    }

    public function switchCurrency(string $code): void
    {
        if (! in_array($code, $this->overview->currencies, true)) {
            return;
        }

        $this->currency = $code;
        $this->resetPage();

        unset($this->overview, $this->transactions);
    }

    public function updatedPeriod(): void
    {
        $this->period = $this->activePeriod()->value;
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.wallet.overview', [
            'overview' => $this->overview,
            'transactions' => $this->transactions,
            'tabs' => WalletTab::cases(),
            'periods' => WalletPeriod::cases(),
            'activeTab' => $this->activeTab(),
            'links' => $this->links(),
        ]);
    }

    private function activeTab(): WalletTab
    {
        return WalletTab::tryFrom($this->tab) ?? WalletTab::All;
    }

    private function activePeriod(): WalletPeriod
    {
        return WalletPeriod::tryFrom($this->period) ?? WalletPeriod::All;
    }

    private function reader(): WalletReader
    {
        return app(WalletReader::class);
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** @return array{deposit: ?string, withdraw: ?string, browse: ?string} */
    protected function links(): array
    {
        $routes = (array) config('greenland.wallet.routes', []);

        $resolve = function (array $names): ?string {
            foreach ($names as $name) {
                if (! Route::has($name)) {
                    continue;
                }

                try {
                    return route($name);
                } catch (UrlGenerationException) {
                    continue;
                }
            }

            return null;
        };

        return [
            'deposit' => $resolve((array) ($routes['deposit'] ?? [])),
            'withdraw' => $resolve((array) ($routes['withdraw'] ?? [])),
            'browse' => $resolve((array) ($routes['browse'] ?? [])),
        ];
    }
}
