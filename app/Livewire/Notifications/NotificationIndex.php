<?php

namespace App\Livewire\Notifications;

use App\Enums\NotificationCategory;
use App\Models\User;
use App\Services\Notifications\NotificationCatalog;
use App\Services\Notifications\NotificationPresenter;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Notifications'])]
class NotificationIndex extends Component
{
    use WithPagination;

    /** Dispatched after any change so other components (the bell) can refresh. */
    public const UPDATED_EVENT = 'notifications-updated';

    /** "all" or "unread". Raw URL input is never trusted: see unreadOnly(). */
    #[Url(as: 'filter', except: 'all')]
    public string $filter = 'all';

    /** A NotificationCategory value, or empty for every category. See activeCategory(). */
    #[Url(as: 'category', except: '')]
    public string $category = '';

    /** Set from the browser when the delete dialog opens. Always validated and user-scoped. */
    public ?string $pendingDeleteId = null;

    #[Computed]
    public function notifications(): LengthAwarePaginator
    {
        $perPage = max(1, (int) config('greenland.notifications.per_page', 15));
        $presenter = app(NotificationPresenter::class);

        $load = fn (int $page) => $this->listQuery()
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (DatabaseNotification $notification) => $presenter->present($notification));

        $paginator = $load(max(1, $this->getPage()));

        // The list shrank while the user was on a later page: step back to the last real page.
        if ($paginator->isEmpty() && $paginator->currentPage() > 1) {
            $this->setPage($paginator->lastPage());
            $paginator = $load($this->getPage());
        }

        return $paginator;
    }

    #[Computed]
    public function unreadCount(): int
    {
        return $this->mine()->whereNull('read_at')->count();
    }

    #[Computed]
    public function totalCount(): int
    {
        return $this->mine()->count();
    }

    public function setFilter(string $value): void
    {
        $this->filter = $value === 'unread' ? 'unread' : 'all';
        $this->resetPage();
    }

    public function setCategory(string $value): void
    {
        $this->category = NotificationCategory::tryFrom($value)?->isFilterable() ? $value : '';
        $this->resetPage();
    }

    public function markAsRead(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $changed = $this->mine()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);

        if ($changed > 0) {
            $this->dispatch(self::UPDATED_EVENT);
        }
    }

    public function markAllAsRead(): void
    {
        $changed = $this->mine()->whereNull('read_at')->update(['read_at' => now()]);

        if ($changed > 0) {
            $this->dispatch(self::UPDATED_EVENT);
        }
    }

    public function confirmDelete(): void
    {
        $id = $this->pendingDeleteId;
        $this->pendingDeleteId = null;

        if (is_string($id) && Str::isUuid($id)) {
            $this->mine()->whereKey($id)->delete();
        }

        Flux::modal('delete-notification')->close();
        $this->dispatch(self::UPDATED_EVENT);
    }

    public function clearAll(): void
    {
        $this->mine()->delete();
        $this->resetPage();

        Flux::modal('clear-all-notifications')->close();
        $this->dispatch(self::UPDATED_EVENT);
    }

    public function render(): View
    {
        return view('livewire.notifications.index', [
            'notifications' => $this->notifications,
            'unreadCount' => $this->unreadCount,
            'totalCount' => $this->totalCount,
            'categories' => NotificationCategory::filterable(),
            'activeCategory' => $this->activeCategory(),
            'unreadOnly' => $this->unreadOnly(),
        ]);
    }

    private function unreadOnly(): bool
    {
        return $this->filter === 'unread';
    }

    private function activeCategory(): ?NotificationCategory
    {
        $category = NotificationCategory::tryFrom($this->category);

        return $category?->isFilterable() ? $category : null;
    }

    /** Only the signed-in user's notifications, with the relation's default ordering removed. */
    private function mine(): MorphMany
    {
        return $this->user()->notifications()->reorder();
    }

    private function listQuery(): MorphMany
    {
        $query = $this->mine()->latest('created_at')->orderByDesc('id');

        if ($this->unreadOnly()) {
            $query->whereNull('read_at');
        }

        if ($category = $this->activeCategory()) {
            $query->whereIn('type', app(NotificationCatalog::class)->typesFor($category));
        }

        return $query;
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}