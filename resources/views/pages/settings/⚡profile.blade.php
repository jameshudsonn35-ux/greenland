<?php

use App\Concerns\ProfileValidationRules;
use App\Models\Country;
use App\Models\Currency;
use App\Models\User;
use App\Rules\Registration\Username;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component
{
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $phone = '';

    public string $country_code = '';

    public string $display_currency = 'USD';

    public ?TemporaryUploadedFile $avatarUpload = null;

    public function mount(): void
    {
        $user = $this->currentUser();

        $this->name = $user->name;
        $this->email = $user->email;
        $this->username = $user->username ?? '';
        $this->phone = $user->phone ?? '';
        $this->country_code = $user->country_code ?? '';
        $this->display_currency = Str::upper((string) ($user->display_currency ?: 'USD'));
    }

    public function updatedAvatarUpload(): void
    {
        $this->validateOnly('avatarUpload', [
            'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    public function updateProfileInformation(): void
    {
        $user = $this->currentUser();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $this->username = Str::lower(trim($this->username));
        $this->phone = trim($this->phone);
        $this->country_code = Str::upper(trim($this->country_code));
        $this->display_currency = Str::upper(trim($this->display_currency));

        $additionalRules = [
            'username' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country_code' => filled($this->country_code)
                ? ['required', 'string', 'size:2']
                : ['nullable'],
            'display_currency' => ['required', 'string', 'size:3'],
            'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (filled($this->username) && $this->username !== $user->username) {
            $additionalRules['username'] = [
                'required',
                'string',
                'max:40',
                new Username,
                Rule::unique(User::class, 'username')->ignore($user->id),
            ];
        }

        if (filled($this->country_code) && $this->country_code !== $user->country_code) {
            $additionalRules['country_code'][] = Rule::exists('countries', 'iso2')
                ->where('is_active', true)
                ->where(fn ($query) => $query->where('risk_level', '!=', 'blocked'));
        }

        if ($this->display_currency !== Str::upper((string) ($user->display_currency ?: 'USD'))) {
            $additionalRules['display_currency'][] = Rule::exists('currencies', 'code')
                ->where('is_active', true);
        }

        $validated = $this->validate(array_merge($this->profileRules($user->id), $additionalRules));

        $validated['username'] = filled($this->username) ? $this->username : null;
        $validated['phone'] = filled($this->phone) ? $this->phone : null;
        $validated['country_code'] = filled($this->country_code) ? $this->country_code : null;
        $validated['display_currency'] = $this->display_currency;
        unset($validated['avatarUpload']);

        $previousAvatar = $user->avatar;

        if ($this->avatarUpload instanceof TemporaryUploadedFile) {
            $avatarPath = $this->avatarUpload->storePublicly('avatars', 'public');

            if (! is_string($avatarPath)) {
                throw new \RuntimeException('Unable to store the uploaded profile image.');
            }

            $validated['avatar'] = $avatarPath;
        }

        $user->forceFill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        $this->avatarUpload = null;

        if (isset($validated['avatar']) && $previousAvatar !== $validated['avatar']) {
            $this->deleteStoredAvatar($previousAvatar);
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    public function removeAvatar(): void
    {
        $user = $this->currentUser();
        $previousAvatar = $user->avatar;

        $user->forceFill(['avatar' => null])->save();
        $this->deleteStoredAvatar($previousAvatar);

        Flux::toast(variant: 'success', text: __('Profile picture removed.'));
    }

    public function resendVerificationNotification(): void
    {
        $user = $this->currentUser();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Get active countries, retaining the user's current selection if it is no longer active.
     *
     * @return EloquentCollection<int, Country>
     */
    #[Computed]
    public function countries(): EloquentCollection
    {
        $user = $this->currentUser();

        return Country::query()
            ->where(fn ($query) => $query->active()->orWhere('iso2', $user->country_code))
            ->orderBy('name')
            ->get(['iso2', 'name']);
    }

    /**
     * Get active display currencies, retaining the user's current selection if it is no longer active.
     *
     * @return EloquentCollection<int, Currency>
     */
    #[Computed]
    public function currencies(): EloquentCollection
    {
        $user = $this->currentUser();

        return Currency::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('code', $user->display_currency))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get(['code', 'name', 'symbol']);
    }

    #[Computed]
    public function profileAvatarPreviewUrl(): ?string
    {
        if (! $this->avatarUpload instanceof TemporaryUploadedFile) {
            return null;
        }

        if (! in_array($this->avatarUpload->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return $this->avatarUpload->temporaryUrl();
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = $this->currentUser();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        $user = $this->currentUser();

        return ! $user instanceof MustVerifyEmail
            || ($user instanceof MustVerifyEmail && $user->hasVerifiedEmail());
    }

    #[Computed]
    public function canManageTwoFactor(): bool
    {
        return \Laravel\Fortify\Features::canManageTwoFactorAuthentication();
    }

    #[Computed]
    public function twoFactorEnabled(): bool
    {
        return $this->currentUser()->hasEnabledTwoFactorAuthentication();
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function deleteStoredAvatar(?string $avatarPath): void
    {
        if (! $avatarPath || ! Str::startsWith($avatarPath, 'avatars/')) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($avatarPath) && ! $disk->delete($avatarPath)) {
            throw new \RuntimeException('Unable to remove the previous profile image.');
        }
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile & account')" :subheading="__('Update your personal details and account information.')">
        <div class="space-y-5">
            <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="profile-identity-title">
                <div class="relative h-24 overflow-hidden bg-gradient-to-r from-emerald-700 via-green-600 to-lime-500 sm:h-28">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;" aria-hidden="true"></div>
                    <div class="absolute -right-10 -top-20 size-56 rounded-full border-[24px] border-white/10" aria-hidden="true"></div>
                    <div class="absolute -right-1 -top-12 size-40 rounded-full border border-white/20" aria-hidden="true"></div>
                </div>

                <div class="flex flex-col gap-4 px-5 pb-5 sm:flex-row sm:items-end sm:px-6 sm:pb-6">
                    <x-ui.avatar
                        :name="auth()->user()->name"
                        :src="$this->profileAvatarPreviewUrl ?? auth()->user()->avatarUrl()"
                        size="lg"
                        class="z-10 -mt-10 size-20 border-4 border-surface bg-surface shadow-lift sm:-mt-12 sm:size-24"
                    />
                    <div class="min-w-0 flex-1 sm:pb-1">
                        <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-primary">{{ __('Greenland member') }}</p>
                        <h2 id="profile-identity-title" class="mt-1 truncate text-xl font-extrabold tracking-tight text-txt sm:text-2xl">{{ auth()->user()->name }}</h2>
                        <p class="mt-1 truncate text-sm text-muted">{{ auth()->user()->email }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:pb-1">
                        <label for="profile-avatar" class="inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-primary/5 focus-within:ring-2 focus-within:ring-primary/40">
                            <flux:icon.camera class="size-4 text-primary" />
                            {{ __('Change photo') }}
                        </label>
                        <input
                            id="profile-avatar"
                            type="file"
                            wire:model="avatarUpload"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            aria-describedby="profile-avatar-help"
                        >

                        @if ($avatarUpload)
                            <button type="button" wire:click="$set('avatarUpload', null)" class="inline-flex min-h-10 items-center rounded-xl px-3 text-xs font-bold text-muted transition hover:bg-surface-2 hover:text-txt">
                                {{ __('Discard') }}
                            </button>
                        @elseif (auth()->user()->avatar)
                            <button type="button" wire:click="removeAvatar" class="inline-flex min-h-10 items-center rounded-xl px-3 text-xs font-bold text-danger transition hover:bg-danger/5" wire:loading.attr="disabled" wire:target="removeAvatar">
                                {{ __('Remove') }}
                            </button>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-2 border-t border-line bg-surface-2/50 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p id="profile-avatar-help" class="text-xs leading-relaxed text-muted">{{ __('Choose a square JPG, PNG, or WebP image up to 2 MB.') }}</p>
                    @error('avatarUpload')
                        <p class="text-xs font-semibold text-danger" role="alert">{{ $message }}</p>
                    @enderror
                    <span wire:loading wire:target="avatarUpload" class="text-xs font-semibold text-primary">{{ __('Uploading photo…') }}</span>
                </div>
            </section>

            <form wire:submit="updateProfileInformation">
                <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="profile-details-title">
                    <div class="border-b border-line px-5 py-5 sm:px-6">
                        <h2 id="profile-details-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Personal details') }}</h2>
                        <p class="mt-1 text-sm leading-5 text-muted">{{ __('These details help personalize your Greenland experience.') }}</p>
                    </div>

                    <div class="grid gap-x-5 gap-y-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div>
                            <label for="profile-name" class="mb-2 block text-sm font-bold text-txt">{{ __('Full name') }}</label>
                            <input id="profile-name" type="text" wire:model="name" required autocomplete="name" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('name')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="profile-username" class="mb-2 block text-sm font-bold text-txt">{{ __('Username') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                            <div class="flex min-h-11 items-center rounded-xl border border-line bg-surface-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                <span class="shrink-0 pl-3.5 text-sm text-muted">@</span>
                                <input id="profile-username" type="text" wire:model="username" maxlength="30" autocomplete="username" class="w-full min-w-0 bg-transparent px-2 py-3 text-sm text-txt outline-none">
                            </div>
                            @error('username')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-muted">{{ __('Use 3–30 lowercase letters, numbers, or underscores.') }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="profile-email" class="mb-2 block text-sm font-bold text-txt">{{ __('Email address') }}</label>
                            <input id="profile-email" type="email" wire:model="email" required autocomplete="email" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('email')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror

                            @if ($this->hasUnverifiedEmail)
                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-warning">
                                        <flux:icon.exclamation-circle class="size-4" />
                                        {{ __('Email not verified') }}
                                    </span>
                                    @if (Route::has('verification.notice'))
                                        <a href="{{ route('verification.notice') }}" wire:navigate class="text-xs font-bold text-primary underline-offset-4 hover:underline">{{ __('Open verification') }}</a>
                                    @endif
                                    <button type="button" wire:click="resendVerificationNotification" class="text-xs font-bold text-primary underline-offset-4 hover:underline">
                                        {{ __('Resend email') }}
                                    </button>
                                </div>

                                @if (session('status') === 'verification-link-sent')
                                    <p class="mt-2 text-xs font-semibold text-success" role="status">{{ __('A new verification link has been sent to your email address.') }}</p>
                                @endif
                            @else
                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-success">
                                    <flux:icon.check-circle class="size-4" />
                                    {{ __('Email verified') }}
                                </p>
                            @endif
                        </div>

                        <div>
                            <label for="profile-phone" class="mb-2 block text-sm font-bold text-txt">{{ __('Phone number') }} <span class="font-normal text-muted">({{ __('optional') }})</span></label>
                            <input id="profile-phone" type="tel" wire:model="phone" maxlength="40" autocomplete="tel" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('phone')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="profile-country" class="mb-2 block text-sm font-bold text-txt">{{ __('Country or region') }}</label>
                            <select id="profile-country" wire:model="country_code" autocomplete="country" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                <option value="">{{ __('Select your country') }}</option>
                                @foreach ($this->countries as $country)
                                    <option value="{{ $country->iso2 }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                            @error('country_code')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="profile-currency" class="mb-2 block text-sm font-bold text-txt">{{ __('Display currency') }}</label>
                            <select id="profile-currency" wire:model="display_currency" class="w-full rounded-xl border border-line bg-surface-2 px-3.5 py-3 text-sm text-txt outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                                @if (! $this->currencies->contains('code', $display_currency))
                                    <option value="{{ $display_currency }}">{{ $display_currency }}</option>
                                @endif
                                @foreach ($this->currencies as $currency)
                                    <option value="{{ $currency->code }}">{{ $currency->code }} — {{ $currency->name }} ({{ $currency->symbol }})</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ __('Display preference only. This does not convert your balance or transactions.') }}</p>
                            @error('display_currency')<p class="mt-1.5 text-xs text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-line bg-surface-2/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p class="text-xs leading-relaxed text-muted">{{ __('Your details are only shared where needed to provide Greenland services.') }}</p>
                        <button type="submit" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-wait disabled:opacity-60 sm:w-auto" wire:loading.attr="disabled" wire:target="updateProfileInformation">
                            <span wire:loading.remove wire:target="updateProfileInformation" class="inline-flex items-center gap-2"><flux:icon.check class="size-4" /> {{ __('Save changes') }}</span>
                            <span wire:loading wire:target="updateProfileInformation" class="inline-flex items-center gap-2"><span class="size-4 animate-spin rounded-full border-2 border-primary-foreground/40 border-t-primary-foreground"></span> {{ __('Saving…') }}</span>
                        </button>
                    </div>
                </section>
            </form>

            <div class="grid gap-5 lg:grid-cols-2">
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="account-verification-title">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                            <flux:icon.shield-check class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="account-verification-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Account verification') }}</h2>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-[10px] font-bold',
                                    'bg-success/10 text-success' => ! $this->hasUnverifiedEmail,
                                    'bg-warning/10 text-warning' => $this->hasUnverifiedEmail,
                                ])>
                                    {{ $this->hasUnverifiedEmail ? __('Action needed') : __('Email verified') }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-muted">{{ __('Verify your email and continue identity verification whenever you are ready.') }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2">
                        @if ($this->hasUnverifiedEmail && Route::has('verification.notice'))
                            <a href="{{ route('verification.notice') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                                {{ __('Verify email') }}
                                <flux:icon.arrow-up-right class="size-3.5" />
                            </a>
                        @endif

                        @if (Route::has('settings.identity'))
                            <a href="{{ route('settings.identity', ['scope' => 'personal']) }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                                {{ __('Personal verification') }}
                                <flux:icon.arrow-up-right class="size-3.5 text-primary" />
                            </a>
                        @endif

                        @if (Route::has('merchant.kyc') && auth()->user()->activeSellerSubscription() !== null && auth()->user()->sellerProfile()->exists())
                            <a href="{{ route('merchant.kyc') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                                {{ __('Business verification') }}
                                <flux:icon.arrow-up-right class="size-3.5 text-primary" />
                            </a>
                        @elseif (Route::has('seller.onboarding'))
                            <a href="{{ route('seller.onboarding') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                                {{ __('Open business onboarding') }}
                                <flux:icon.arrow-up-right class="size-3.5 text-primary" />
                            </a>
                        @endif
                    </div>
                </section>

                @if ($this->canManageTwoFactor)
                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="two-factor-card-title">
                        <div class="flex items-start gap-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-primary-soft text-primary">
                                <flux:icon.key class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 id="two-factor-card-title" class="text-base font-extrabold tracking-tight text-txt">{{ __('Two-factor authentication') }}</h2>
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-[10px] font-bold',
                                        'bg-success/10 text-success' => $this->twoFactorEnabled,
                                        'bg-surface-2 text-muted' => ! $this->twoFactorEnabled,
                                    ])>{{ $this->twoFactorEnabled ? __('Enabled') : __('Not enabled') }}</span>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-muted">{{ __('Add an extra layer of protection with a verification code when you sign in.') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('security.edit') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-primary/5">
                            {{ $this->twoFactorEnabled ? __('Manage 2FA') : __('Set up 2FA') }}
                            <flux:icon.arrow-right class="size-3.5 text-primary" />
                        </a>
                    </section>
                @endif
            </div>

            @if ($this->showDeleteUser)
                <livewire:pages::settings.delete-user-form />
            @endif
        </div>
    </x-pages::settings.layout>
</section>
