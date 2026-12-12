<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="overflow-hidden rounded-3xl border border-danger/20 bg-surface shadow-soft" aria-labelledby="delete-account-title">
    <header class="flex items-start gap-4 border-b border-danger/10 bg-danger/5 px-5 py-5 sm:px-6">
        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-danger/10 text-danger">
            <flux:icon.trash class="size-5" />
        </span>
        <div class="min-w-0">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-danger">{{ __('Danger zone') }}</p>
            <h2 id="delete-account-title" class="mt-1 text-base font-extrabold tracking-tight text-txt">{{ __('Delete account') }}</h2>
            <p class="mt-1 text-sm leading-6 text-muted">{{ __('Delete your account and all of its resources') }}</p>
        </div>
    </header>

    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <p class="max-w-2xl text-sm leading-6 text-muted">{{ __('You will be asked to confirm your password before continuing.') }}</p>

        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger" data-test="delete-user-button" class="shrink-0">
                <flux:icon.trash class="size-4" />
                {{ __('Delete account') }}
            </flux:button>
        </flux:modal.trigger>
    </div>

    <livewire:pages::settings.delete-user-modal />
</section>
