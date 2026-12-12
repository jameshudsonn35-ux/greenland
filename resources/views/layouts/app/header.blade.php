@php
    use App\Enums\KycSubjectType;
    use App\Models\User;
    use App\Support\Navigation\AppShellNavigation;

    $user = auth()->user();
    $workspace = (string) session('app.workspace', 'personal');
    $searchItems = app(AppShellNavigation::class)->searchItems($user instanceof User && $user->is_seller);
    $profileUrl = saferoute('profile.edit');
    $walletUrl = saferoute('wallet');
    $supportUrl = saferoute('support.index');
    $workspaceLabel = $workspace === 'business'
        ? __('Business')
        : __('Personal');
    $showVerifyAlert = $user instanceof User
        && setting_bool('auth.email_verification_required', true)
        && ! $user->hasVerifiedEmail();
    $latestKyc = $user instanceof User ? $user->latestKycVerification(KycSubjectType::Business)->first() : null;
    $showKycAlert = $user instanceof User
        && $user->is_seller
        && $user->activeSellerSubscription() !== null
        && $user->sellerProfile()->exists()
        && setting_bool('merchant_requires_kyc', true)
        && (! $latestKyc || ! $latestKyc->isApproved());
    $kycUrl = saferoute('merchant.kyc');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-background text-txt antialiased"> 
        <x-ui.preloader />

        <div
            x-data="{ drawerOpen: false }"
            x-on:app-open-drawer.window="drawerOpen = true"
            x-on:app-drawer-close.window="drawerOpen = false"
            class="min-h-dvh lg:grid lg:grid-cols-[18rem_minmax(0,1fr)]"
        >
            <livewire:app-sidebar />

            <div class="min-w-0 pb-[calc(var(--bottom-nav-height)+env(safe-area-inset-bottom))] lg:pb-0">
                <header class="sticky top-0 z-30 border-b border-line bg-background/85 px-3 py-2.5 backdrop-blur-xl sm:px-5 lg:px-7">
                    <div class="flex min-h-11 items-center gap-2.5">
                        <button
                            type="button"
                            x-on:click="drawerOpen = true"
                            class="grid size-10 shrink-0 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 lg:hidden"
                            aria-label="{{ __('Open navigation') }}"
                            aria-controls="app-sidebar"
                        >
                            <x-lucide-menu class="size-5" aria-hidden="true" />
                        </button>

                        <div class="shrink-0 lg:hidden max-[400px]:[&_.sidebar-brand-label]:hidden">
                            <x-app-logo :href="saferoute('dashboard')" size="sm" with-name class="text-txt" />
                        </div>

                        <button
                            type="button"
                            x-on:click="$dispatch('app-open-search')"
                            class="hidden h-11 min-w-0 max-w-[34rem] flex-1 items-center gap-2.5 rounded-2xl border border-line bg-surface px-3.5 text-left text-xs font-semibold text-muted shadow-[0_1px_1px_rgba(15,23,42,.03)] transition hover:border-primary/40 hover:bg-surface-2/40 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 lg:flex"
                            aria-keyshortcuts="Control+K Meta+K"
                        >
                            <x-lucide-search class="size-[17px] shrink-0" aria-hidden="true" />
                            <span>{{ __('Search your workspace') }}</span>
                            <kbd class="ml-auto hidden rounded-lg border border-line bg-surface-2 px-2 py-1 text-[9px] font-extrabold text-muted xl:inline">Ctrl K</kbd>
                        </button>

                        <div class="flex-1 lg:hidden"></div>
                        <div class="ml-auto flex shrink-0 items-center gap-1">
                            <livewire:app-message-indicator />

                            <livewire:app-notification-center />

                            <x-ui.theme-toggle class="text-muted hover:bg-surface-2 hover:text-txt" />

                            <div
                                x-data="{ profileOpen: false, workspace: @js($workspace) }"
                                x-on:click.outside="profileOpen = false"
                                x-on:app-workspace-switch.window="workspace = $event.detail.workspace"
                                class="relative ml-0.5"
                            >
                                <button
                                    type="button"
                                    x-on:click="profileOpen = ! profileOpen"
                                    x-on:keydown.escape.window="profileOpen = false"
                                    class="flex h-12 items-center gap-1 transition"
                                    aria-label="{{ __('Open account menu') }}"
                                    aria-haspopup="menu"
                                    x-bind:aria-expanded="profileOpen.toString()"
                                >
                                    <x-ui.avatar
                                        :name="$user instanceof User ? $user->name : ''"
                                        :initials="$user instanceof User ? $user->initials() : '?'"
                                        :src="$user instanceof User ? $user->avatarUrl() : null"
                                        size="md"
                                    />
                                </button>

                                <div
                                    x-show="profileOpen"
                                    x-cloak
                                    x-transition.origin.top.right
                                    class="absolute right-0 top-[calc(100%+0.75rem)] z-[70] w-[min(90vw,18rem)] overflow-hidden rounded-2xl border border-line bg-surface shadow-lift"
                                    role="menu"
                                    aria-label="{{ __('Account menu') }}"
                                >
                                    <div class="flex items-center gap-3 border-b border-line p-3.5">
                                        <x-ui.avatar
                                            :name="$user instanceof User ? $user->name : ''"
                                            :initials="$user instanceof User ? $user->initials() : '?'"
                                            :src="$user instanceof User ? $user->avatarUrl() : null"
                                            size="md"
                                        />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-extrabold text-txt">{{ $user instanceof User ? $user->name : '' }}</p>
                                            <p class="mt-0.5 truncate text-[11px] font-medium text-muted">{{ $user instanceof User ? $user->email : '' }}</p>
                                        </div>
                                    </div>

                                    <div class="border-b border-line p-2.5">
                                        <p class="mb-2 px-1 text-[9px] font-extrabold uppercase tracking-[0.12em] text-muted">{{ __('Workspace') }}</p>
                                        <div class="grid {{ $user instanceof User && $user->is_seller ? 'grid-cols-2' : 'grid-cols-1' }} gap-1 rounded-xl bg-surface-2 p-1" role="group" aria-label="{{ __('Choose workspace') }}">
                                            <button
                                                type="button"
                                                x-on:click="$dispatch('app-workspace-switch', { workspace: 'personal' }); workspace = 'personal'; profileOpen = false"
                                                x-bind:aria-checked="(workspace === 'personal').toString()"
                                                x-bind:class="workspace === 'personal' ? 'bg-surface text-primary shadow-soft' : 'text-muted hover:text-txt'"
                                                class="flex min-h-9 items-center justify-center gap-2 rounded-lg px-2 text-[10px] font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                                role="menuitemradio"
                                            >
                                                <x-lucide-user-round class="size-3.5" aria-hidden="true" />
                                                {{ __('Personal') }}
                                            </button>
                                            @if ($user instanceof User && $user->is_seller)
                                                <button
                                                    type="button"
                                                    x-on:click="$dispatch('app-workspace-switch', { workspace: 'business' }); workspace = 'business'; profileOpen = false"
                                                    x-bind:aria-checked="(workspace === 'business').toString()"
                                                    x-bind:class="workspace === 'business' ? 'bg-surface text-primary shadow-soft' : 'text-muted hover:text-txt'"
                                                    class="flex min-h-9 items-center justify-center gap-2 rounded-lg px-2 text-[10px] font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                                    role="menuitemradio"
                                                >
                                                    <x-lucide-briefcase-business class="size-3.5" aria-hidden="true" />
                                                    {{ __('Business') }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="p-2">
                                        @if ($profileUrl !== '#')
                                            <a href="{{ $profileUrl }}" wire:navigate x-on:click="profileOpen = false" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                                <x-lucide-user-round class="size-4" aria-hidden="true" />
                                                {{ __('Profile settings') }}
                                            </a>
                                        @else
                                            <span aria-disabled="true" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted/60">
                                                <x-lucide-user-round class="size-4" aria-hidden="true" />
                                                {{ __('Profile settings') }}
                                            </span>
                                        @endif

                                        @if ($walletUrl !== '#')
                                            <a href="{{ $walletUrl }}" wire:navigate x-on:click="profileOpen = false" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                                <x-lucide-wallet class="size-4" aria-hidden="true" />
                                                {{ __('Wallet') }}
                                            </a>
                                        @else
                                            <span aria-disabled="true" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted/60">
                                                <x-lucide-wallet class="size-4" aria-hidden="true" />
                                                {{ __('Wallet') }}
                                            </span>
                                        @endif

                                        @if ($supportUrl !== '#')
                                            <a href="{{ $supportUrl }}" wire:navigate x-on:click="profileOpen = false" role="menuitem" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                                <x-lucide-circle-help class="size-4" aria-hidden="true" />
                                                {{ __('Support') }}
                                            </a>
                                        @else
                                            <span aria-disabled="true" class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 text-xs font-bold text-muted/60">
                                                <x-lucide-circle-help class="size-4" aria-hidden="true" />
                                                {{ __('Support') }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="border-t border-line p-2">
                                        <form method="POST" action="{{ saferoute('logout') }}">
                                            @csrf
                                            <button type="submit" role="menuitem" data-test="logout-button" class="flex min-h-10 w-full items-center gap-2.5 rounded-xl px-2.5 text-left text-xs font-extrabold text-danger transition hover:bg-danger/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/40">
                                                <x-lucide-log-out class="size-4" aria-hidden="true" />
                                                {{ __('Log out') }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main id="main" class="mx-auto w-full">
                    <flux:main>
                        @if ($showVerifyAlert || $showKycAlert)
                            <div class="mb-5 w-full min-w-0 space-y-3">
                                @if ($showVerifyAlert)
                                    <x-ui.alert variant="warning">
                                        {{ __('Verify your email to unlock deposits, orders and withdrawals.') }}
                                        @if (\Illuminate\Support\Facades\Route::has('verification.send'))
                                            <x-slot:actions>
                                                <form method="POST" action="{{ route('verification.send') }}">
                                                    @csrf
                                                    <button type="submit">{{ __('Resend email') }}</button>
                                                </form>
                                            </x-slot:actions>
                                        @endif
                                    </x-ui.alert>
                                @endif

                                @if ($showKycAlert)
                                    <x-ui.alert variant="warning" icon="shield" :title="__('Identity verification required')">
                                        {{ __('Complete verification to publish listings and receive payouts.') }}
                                        @if ($kycUrl !== '#')
                                            <x-slot:actions>
                                                <a href="{{ $kycUrl }}" wire:navigate>{{ __('Continue verification') }} →</a>
                                            </x-slot:actions>
                                        @endif
                                    </x-ui.alert>
                                @endif
                            </div>
                        @endif
                        {{ $slot }}
                    </flux:main>
                </main>
            </div>

            <x-layouts::app.search :items="$searchItems" />
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @stack('scripts')
        @livewireScripts
        @fluxScripts
    </body>
</html>
