<?php

namespace App\Livewire\Referrals;

use App\Enums\ReferralFilter;
use App\Models\User;
use App\Services\Referrals\Data\ReferralOverview;
use App\Services\Referrals\ReferralCodeIssuer;
use App\Services\Referrals\ReferralDashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Title('Refer & Earn')]
class Overview extends Component
{
    use WithPagination;

    /** Raw URL input is never trusted: it goes through activeFilter(). */
    #[Url(as: 'status', except: 'all')]
    public string $filter = 'all';

    #[Computed]
    public function overview(): ReferralOverview
    {
        return app(ReferralDashboard::class)->overview($this->user());
    }

    #[Computed]
    public function history(): LengthAwarePaginator
    {
        $load = fn (int $page) => app(ReferralDashboard::class)->history(
            $this->user(),
            $this->activeFilter(),
            $page,
            max(1, (int) config('greenland.referrals.per_page', 10)),
        );

        $paginator = $load(max(1, $this->getPage()));

        // The list shrank while the user was on a later page: step back to the last real page.
        if ($paginator->isEmpty() && $paginator->currentPage() > 1) {
            $this->setPage($paginator->lastPage());
            $paginator = $load($this->getPage());
        }

        return $paginator;
    }

    public function switchFilter(string $value): void
    {
        $this->filter = (ReferralFilter::tryFrom($value) ?? ReferralFilter::All)->value;
        $this->resetPage();
    }

    public function createCode(ReferralCodeIssuer $issuer): void
    {
        $this->resetErrorBag('code');

        if (! $this->overview->program->enabled) {
            $this->addError('code', __('The referral programme is paused right now.'));

            return;
        }

        try {
            $issuer->issueFor($this->user());
        } catch (Throwable $e) {
            report($e);
            $this->addError('code', __('We could not create your referral link. Please try again.'));

            return;
        }

        unset($this->overview);
    }

    public function render(): View
    {
        return view('livewire.referrals.overview', [
            'overview' => $this->overview,
            'history' => $this->history,
            'filters' => ReferralFilter::cases(),
            'activeFilter' => $this->activeFilter(),
        ]);
    }

    private function activeFilter(): ReferralFilter
    {
        return ReferralFilter::tryFrom($this->filter) ?? ReferralFilter::All;
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}