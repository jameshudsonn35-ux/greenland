<?php

use App\Models\User;
use App\Support\Navigation\UnreadMessageCounter;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function unreadCount(): int
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return app(UnreadMessageCounter::class)->countFor($user);
    }
};
?>

@php
    $messagesUrl = saferoute('messages');
    $unreadCount = $this->unreadCount;
    $messageLabel = trans_choice(':count unread message|:count unread messages', $unreadCount, ['count' => $unreadCount]);
@endphp

<div wire:poll.45s>
    @if ($messagesUrl !== '#')
        <a
            href="{{ $messagesUrl }}"
            wire:navigate
            class="relative grid size-10 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
            aria-label="{{ $unreadCount > 0 ? $messageLabel : __('Messages') }}"
        >
            <x-lucide-message-circle class="size-[18px]" aria-hidden="true" />
            @if ($unreadCount > 0)
                <span class="absolute right-0.5 top-0.5 grid min-h-[17px] min-w-[17px] place-items-center rounded-full border-2 border-background bg-danger px-1 text-[8px] font-extrabold leading-none text-white">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </a>
    @else
        <span
            class="relative grid size-10 place-items-center rounded-xl text-muted"
            aria-label="{{ $unreadCount > 0 ? $messageLabel : __('Messages') }}"
            aria-disabled="true"
            title="{{ __('Messages will be available here soon.') }}"
        >
            <x-lucide-message-circle class="size-[18px]" aria-hidden="true" />
            @if ($unreadCount > 0)
                <span class="absolute right-0.5 top-0.5 grid min-h-[17px] min-w-[17px] place-items-center rounded-full border-2 border-background bg-danger px-1 text-[8px] font-extrabold leading-none text-white">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </span>
    @endif
</div>
