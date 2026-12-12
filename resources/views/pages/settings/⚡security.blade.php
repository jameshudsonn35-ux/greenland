<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Security settings')] class extends Component
{
    use PasswordValidationRules;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $exception) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $exception;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /**
     * Sign out the user's other database-backed sessions after password confirmation.
     */
    public function logoutOtherSessions(): void
    {
        if (config('session.driver') !== 'database') {
            throw new \RuntimeException('Signing out other sessions requires database session storage.');
        }

        try {
            $this->validate([
                'current_password' => $this->currentPasswordRules(),
            ]);
        } catch (ValidationException $exception) {
            $this->reset('current_password');

            throw $exception;
        }

        DB::connection(config('session.connection'))
            ->table((string) config('session.table'))
            ->where('user_id', auth()->user()->id)
            ->where('id', '!=', Session::getId())
            ->delete();

        $this->reset('current_password');

        Flux::toast(variant: 'success', text: __('Other sessions have been signed out.'));
    }

    /**
     * Get the active sessions belonging to this user, excluding the current browser.
     *
     * @return Collection<int, object>
     */
    #[Computed]
    public function activeSessions(): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::connection(config('session.connection'))
            ->table((string) config('session.table'))
            ->where('user_id', auth()->user()->id)
            ->where('id', '!=', Session::getId())
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->limit(10)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);
    }

    public function loadPasskeys(): void
    {
        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    public function confirmDelete(int $passkeyId): void
    {
        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! $this->deletingPasskeyId) {
            return;
        }

        $passkey = auth()->user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(auth()->user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }

    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Security & sign-in')" :subheading="__('Protect your account and manage the ways you sign in.')">
        <div class="space-y-5">
            <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="password-title">
                <div class="flex items-start gap-4 border-b border-line px-5 py-5 sm:px-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                        <flux:icon.lock-closed class="size-5" />
                    </span>
                    <div>
                        <h2 id="password-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Password') }}</h2>
                        <p class="mt-1 text-sm leading-5 text-muted">{{ __('Choose a strong password that you do not use elsewhere.') }}</p>
                    </div>
                </div>

                <form method="POST" wire:submit="updatePassword" class="p-5 sm:p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <flux:input
                                wire:model="current_password"
                                :label="__('Current password')"
                                type="password"
                                required
                                autocomplete="current-password"
                                viewable
                            />
                        </div>
                        <flux:input
                            wire:model="password"
                            :label="__('New password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                        />
                        <flux:input
                            wire:model="password_confirmation"
                            :label="__('Confirm password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                        />
                    </div>
                    <div class="mt-5 flex justify-end border-t border-line pt-5">
                        <flux:button variant="primary" type="submit" data-test="update-password-button">
                            {{ __('Update password') }}
                        </flux:button>
                    </div>
                </form>
            </section>

            @if ($canManageTwoFactor)
                <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="two-factor-title" wire:cloak>
                    <div class="flex flex-col gap-4 border-b border-line bg-primary-soft/30 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-surface text-primary shadow-soft">
                                <flux:icon.shield-check class="size-5" />
                            </span>
                            <div>
                                <h2 id="two-factor-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Two-factor authentication') }}</h2>
                                <p class="mt-1 max-w-xl text-sm leading-5 text-muted">{{ __('Add an extra layer of protection with a verification code when you sign in.') }}</p>
                            </div>
                        </div>
                        <span @class([
                            'inline-flex w-fit items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold',
                            'bg-success/10 text-success' => $twoFactorEnabled,
                            'bg-surface text-muted ring-1 ring-line' => ! $twoFactorEnabled,
                        ])>
                            <span @class(['size-2 rounded-full', 'bg-success' => $twoFactorEnabled, 'bg-muted' => ! $twoFactorEnabled])></span>
                            {{ $twoFactorEnabled ? __('Enabled') : __('Not enabled') }}
                        </span>
                    </div>

                    <div class="p-5 sm:p-6">
                        @if ($twoFactorEnabled)
                            <div class="space-y-5">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <flux:text>
                                        {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                                    </flux:text>
                                    <flux:button variant="danger" wire:click="disable">
                                        {{ __('Disable 2FA') }}
                                    </flux:button>
                                </div>

                                <div class="border-t border-line pt-5">
                                    <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                                <p class="max-w-2xl text-sm leading-6 text-muted">
                                    {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                                </p>
                                <flux:modal.trigger name="two-factor-setup-modal">
                                    <flux:button
                                        variant="primary"
                                        wire:click="$dispatch('start-two-factor-setup')"
                                    >
                                        {{ __('Enable 2FA') }}
                                    </flux:button>
                                </flux:modal.trigger>
                            </div>

                            <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                        @endif
                    </div>
                </section>
            @endif

            @if ($canManagePasskeys)
                <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="passkeys-title">
                    <div class="flex items-start gap-4 border-b border-line px-5 py-5 sm:px-6">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                            <flux:icon.key class="size-5" />
                        </span>
                        <div>
                            <h2 id="passkeys-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Passkeys') }}</h2>
                            <p class="mt-1 text-sm leading-5 text-muted">{{ __('Manage your passkeys for passwordless sign-in') }}</p>
                        </div>
                    </div>

                    <div class="space-y-5 p-5 sm:p-6">
                        <div class="overflow-hidden rounded-2xl border border-line">
                            @forelse ($passkeys as $passkey)
                                <div wire:key="passkey-{{ $passkey['id'] }}" class="flex items-center justify-between gap-4 p-4 {{ ! $loop->last ? 'border-b border-line' : '' }}">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-muted">
                                            <flux:icon.key class="size-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="truncate text-sm font-bold text-txt">{{ $passkey['name'] }}</p>
                                                @if ($passkey['authenticator'])
                                                    <flux:badge size="sm">{{ $passkey['authenticator'] }}</flux:badge>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-xs text-muted">
                                                {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                                @if ($passkey['last_used_at_diff'])
                                                    <span class="mx-1 opacity-50">/</span>
                                                    {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <flux:button
                                        variant="ghost"
                                        size="sm"
                                        icon="trash"
                                        icon:variant="outline"
                                        wire:click="confirmDelete({{ $passkey['id'] }})"
                                        class="text-danger"
                                        aria-label="{{ __('Remove passkey') }}"
                                    />
                                </div>
                            @empty
                                <div class="px-5 py-8 text-center">
                                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-surface-2 text-muted">
                                        <flux:icon.key class="size-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-bold text-txt">{{ __('No passkeys yet') }}</p>
                                    <p class="mt-1 text-sm text-muted">{{ __('Add a passkey to sign in without a password') }}</p>
                                </div>
                            @endforelse
                        </div>

                        <x-passkey-registration />
                    </div>
                </section>
            @endif

            <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="sessions-title">
                <div class="flex items-start gap-4 border-b border-line px-5 py-5 sm:px-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                        <flux:icon.computer-desktop class="size-5" />
                    </span>
                    <div>
                        <h2 id="sessions-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Login sessions') }}</h2>
                        <p class="mt-1 text-sm leading-5 text-muted">{{ __('See where your account is signed in. Sign out sessions you do not recognize.') }}</p>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    @if (config('session.driver') !== 'database')
                        <p class="rounded-xl bg-surface-2 px-4 py-3 text-sm text-muted">{{ __('Session details are unavailable with the current session store.') }}</p>
                    @else
                        <div class="overflow-hidden rounded-2xl border border-line">
                            <div class="flex flex-col gap-3 bg-primary-soft/25 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success/10 text-success">
                                        <flux:icon.computer-desktop class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-extrabold text-txt">{{ __('This browser') }}</p>
                                            <span class="rounded-full bg-success/10 px-2.5 py-1 text-[10px] font-bold text-success">{{ __('Current session') }}</span>
                                        </div>
                                        <p class="mt-1 truncate text-xs text-muted">{{ \Illuminate\Support\Str::limit(request()->userAgent() ?: __('Unknown browser'), 100) }}</p>
                                    </div>
                                </div>
                                <p class="shrink-0 text-xs text-muted">{{ request()->ip() ?: __('IP unavailable') }} · {{ __('Active now') }}</p>
                            </div>

                            @forelse ($this->activeSessions as $session)
                                <div wire:key="session-{{ $session->id }}" class="flex flex-col gap-3 border-t border-line p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-muted">
                                            <flux:icon.computer-desktop class="size-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-txt">{{ __('Another browser') }}</p>
                                            <p class="mt-1 truncate text-xs text-muted">{{ \Illuminate\Support\Str::limit($session->user_agent ?: __('Unknown browser'), 100) }}</p>
                                        </div>
                                    </div>
                                    <p class="shrink-0 text-xs text-muted">{{ $session->ip_address ?: __('IP unavailable') }} · {{ \Illuminate\Support\Carbon::createFromTimestamp((int) $session->last_activity)->diffForHumans() }}</p>
                                </div>
                            @empty
                                <p class="border-t border-line px-4 py-3 text-sm text-muted">{{ __('No other active sessions were found.') }}</p>
                            @endforelse
                        </div>

                        @if ($this->activeSessions->isNotEmpty())
                            <form wire:submit="logoutOtherSessions" class="mt-5 grid gap-4 rounded-2xl border border-line bg-surface-2/50 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                                <div>
                                    <label for="sessions-current-password" class="mb-2 block text-sm font-bold text-txt">{{ __('Confirm your password to sign out other sessions') }}</label>
                                    <input id="sessions-current-password" type="password" wire:model="current_password" autocomplete="current-password" required class="w-full rounded-xl border border-line bg-surface px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                    @error('current_password')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                                </div>
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-danger/30 bg-danger/5 px-4 text-xs font-extrabold text-danger transition hover:bg-danger/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/30 disabled:cursor-wait disabled:opacity-60" wire:loading.attr="disabled" wire:target="logoutOtherSessions">
                                    <flux:icon.arrow-right-start-on-rectangle class="size-4" />
                                    {{ __('Sign out other sessions') }}
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </section>
        </div>
    </x-pages::settings.layout>

    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('Remove passkey') }}</flux:heading>
                <flux:text>
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </flux:text>
            </div>

            <div class="flex justify-end gap-3">
                <flux:button variant="outline" wire:click="closeDeleteModal">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="deletePasskey">
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>
