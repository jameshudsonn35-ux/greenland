<?php

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function notificationItems(): Collection
    {
        return $this->user()
            ->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => (string) $notification->getKey(),
                'title' => (string) data_get($notification->data, 'title', __('Notification')),
                'body' => (string) data_get($notification->data, 'body', ''),
                'category' => (string) data_get($notification->data, 'category', 'general'),
                'created_at' => $notification->created_at,
                'read' => $notification->read_at !== null,
                'url' => $this->destination($notification->data),
            ]);
    }

    #[Computed]
    public function unreadCount(): int
    {
        return $this->user()->unreadNotifications()->count();
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = $this->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        unset($this->notificationItems, $this->unreadCount);
    }

    public function markAllAsRead(): void
    {
        $this->user()->unreadNotifications()->update(['read_at' => now()]);

        unset($this->notificationItems, $this->unreadCount);
    }

    public function openNotification(string $notificationId): ?RedirectResponse
    {
        $notification = $this->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();
        unset($this->notificationItems, $this->unreadCount);

        $destination = $this->destination($notification->data);

        return $destination !== null
            ? redirect()->to($destination)
            : null;
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function destination(array $data): ?string
    {
        $route = $data['route'] ?? null;

        if (is_string($route) && Route::has($route)) {
            $parameters = is_array($data['parameters'] ?? null) ? $data['parameters'] : [];

            return saferoute($route, $parameters);
        }

        $url = $data['url'] ?? null;

        if (! is_string($url) || ! Str::startsWith($url, '/') || Str::startsWith($url, '//') || str_contains($url, '\\')) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || ! Str::startsWith((string) ($parts['path'] ?? ''), '/')) {
            return null;
        }

        return $url;
    }
};

?>
@php
$categoryIcons = [
    'security' => 'shield-check',
    'order' => 'package-check',
    'payment' => 'wallet',
    'message' => 'message-circle',
];
@endphp

<div wire:poll.45s x-data="{ open: false }" class="relative">
    <button
        type="button"
        x-on:click="open = ! open"
        x-on:keydown.escape.window="open = false"
        class="relative grid size-10 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
        aria-label="{{ __('Notifications') }}"
        aria-haspopup="dialog"
        x-bind:aria-expanded="open.toString()"
    >
        <x-lucide-bell class="size-[18px]" aria-hidden="true" />
        @if ($this->unreadCount > 0)
            <span class="absolute right-1 top-1 grid min-h-[17px] min-w-[17px] place-items-center rounded-full border-2 border-surface bg-danger px-1 text-[8px] font-extrabold leading-none text-white" aria-label="{{ __(':count unread notifications', ['count' => $this->unreadCount]) }}">
                {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.origin.top
        x-on:click.outside="open = false"
        class="fixed left-1/2 right-auto top-[calc(var(--topbar-height)+0.75rem)] z-[70] flex max-h-[min(76vh,38rem)] w-[min(92vw,24rem)] -translate-x-1/2 flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-lift sm:absolute sm:left-auto sm:right-0 sm:top-[calc(100%+0.75rem)] sm:translate-x-0"
        role="dialog"
        aria-label="{{ __('Notifications') }}"
    >
        <div class="flex items-start justify-between gap-4 border-b border-line px-4 py-3.5">
            <div>
                <h2 class="text-sm font-extrabold text-txt">{{ __('Notifications') }}</h2>
                <p class="mt-0.5 text-[11px] font-medium text-muted">{{ __('Updates about your account and activity.') }}</p>
            </div>
            @if ($this->unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="shrink-0 rounded-lg px-2 py-1 text-[10px] font-extrabold text-primary transition hover:bg-primary/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    {{ __('Mark all read') }}
                </button>
            @endif
        </div>

        <div class="min-h-0 overflow-y-auto p-2">
            @forelse ($this->notificationItems as $notification)
                @php($icon = $categoryIcons[$notification['category']] ?? 'bell')
                <div wire:key="app-notification-{{ $notification['id'] }}" @class([
                    'group flex gap-2 rounded-xl p-2.5 transition',
                    'bg-primary/5' => ! $notification['read'],
                    'hover:bg-surface-2' => $notification['read'],
                ])>
                    <span @class([
                        'grid size-9 shrink-0 place-items-center rounded-xl',
                        'bg-primary/10 text-primary' => ! $notification['read'],
                        'bg-surface-2 text-muted' => $notification['read'],
                    ])>
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <button type="button" wire:click="openNotification('{{ $notification['id'] }}')" class="block w-full text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                            <span class="flex items-start justify-between gap-2">
                                <span class="text-xs font-extrabold text-txt">{{ $notification['title'] }}</span>
                                @if (! $notification['read'])
                                    <span class="mt-1 size-2 shrink-0 rounded-full bg-primary" aria-label="{{ __('Unread') }}"></span>
                                @endif
                            </span>
                            @if ($notification['body'] !== '')
                                <span class="mt-1 block text-[11px] leading-relaxed text-muted">{{ $notification['body'] }}</span>
                            @endif
                            <span class="mt-1.5 block text-[9px] font-semibold text-muted">{{ $notification['created_at']?->diffForHumans() }}</span>
                        </button>

                        @if (! $notification['read'])
                            <button type="button" wire:click="markAsRead('{{ $notification['id'] }}')" class="mt-1 rounded-md py-1 text-[9px] font-extrabold text-primary transition hover:text-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                {{ __('Mark as read') }}
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center">
                    <span class="mx-auto grid size-11 place-items-center rounded-2xl bg-surface-2 text-muted">
                        <x-lucide-bell-off class="size-5" aria-hidden="true" />
                    </span>
                    <p class="mt-3 text-xs font-extrabold text-txt">{{ __('You’re all caught up') }}</p>
                    <p class="mt-1 text-[11px] text-muted">{{ __('New account updates will appear here.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
