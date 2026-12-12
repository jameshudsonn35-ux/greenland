<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-8">
        <x-auth-header
            :eyebrow="__('Sign up')"
            :title="__('Create')"
            :accent="__('your account.')"
            :description="__('Join Greenland in under a minute. We only ask for what we need.')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (! $reg->open)
            <div role="alert" class="flex gap-3 rounded-2xl border border-warning/30 bg-warning-soft p-4 text-sm text-warning-ink">
                <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">{{ __('Sign-up is unavailable right now') }}</p>
                    <p class="mt-1">{{ $reg->closedMessage }}</p>
                </div>
            </div>
        @else
            <form
                id="register-form"
                method="POST"
                action="{{ route('register.store') }}"
                data-captcha="{{ $reg->captcha ? '1' : '0' }}"
                data-min="{{ $reg->passwordMin }}"
                class="flex flex-col gap-5 [&_input:not([type=checkbox])]:h-12 [&_select]:h-12"
            >
                @csrf

                @error('registration')
                    <div role="alert" class="flex gap-3 rounded-2xl border border-danger/30 bg-danger-soft p-4 text-sm text-danger-ink">
                        <flux:icon.exclamation-circle class="mt-0.5 size-5 shrink-0" />
                        <p>{{ $message }}</p>
                    </div>
                @enderror

                {{-- Bait field: real people never see or fill it. Bots do. --}}
                <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
                    <label>
                        {{ __('Leave this field empty') }}
                        <input type="text" name="{{ $reg->honeypot }}" value="" tabindex="-1" autocomplete="off">
                    </label>
                </div>

                {{-- Single-use form token (verified on the server). --}}
                <input type="hidden" name="{{ $reg->challengeField }}" value="{{ $reg->challenge['token'] }}">

                <div class="grid gap-5 {{ $reg->collectUsername ? 'sm:grid-cols-2' : '' }}">
                    <!-- Name -->
                    <flux:input
                        name="name"
                        :label="__('Full name')"
                        :value="old('name')"
                        type="text"
                        required
                        autocomplete="name"
                        maxlength="100"
                        :placeholder="__('Your full name')"
                    />

                    @if ($reg->collectUsername)
                        <!-- Username -->
                        <flux:input
                            name="username"
                            :label="__('Username')"
                            :value="old('username')"
                            type="text"
                            required
                            minlength="3"
                            maxlength="30"
                            pattern="[a-z][a-z0-9_]{2,29}"
                            autocomplete="off"
                            autocapitalize="none"
                            spellcheck="false"
                            :placeholder="__('e.g. ada_l')"
                        />
                    @endif
                </div>

                <!-- Email Address -->
                <flux:input
                    name="email"
                    :label="__('Email address')"
                    :value="old('email')"
                    type="email"
                    required
                    maxlength="190"
                    autocomplete="email"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="email@example.com"
                />

                <!-- Country -->
                <flux:select name="country_code" :label="__('Country')" required>
                    <flux:select.option value="" :selected="! old('country_code', $reg->defaultCountry)">{{ __('Select your country') }}</flux:select.option>
                    @foreach ($reg->countries as $country)
                        <flux:select.option value="{{ $country->iso2 }}" :selected="old('country_code', $reg->defaultCountry) === $country->iso2">
                            {{ $country->glyph }} {{ $country->name }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <!-- Password -->
                <div class="flex flex-col gap-3">
                    <flux:input
                        name="password"
                        :label="__('Password')"
                        type="password"
                        required
                        minlength="{{ $reg->passwordMin }}"
                        maxlength="64"
                        autocomplete="new-password"
                        aria-describedby="password-rules"
                        :placeholder="__('Create a password')"
                        passwordrules="minlength: {{ $reg->passwordMin }}; maxlength: 64; required: lower; required: upper; required: digit;"
                        viewable
                    />

                    <ul id="password-rules" class="grid gap-1.5 text-xs text-muted">
                        <li data-rule="length" class="group flex items-center gap-2 data-[ok=true]:text-success-ink">
                            <span aria-hidden="true" class="grid size-4 shrink-0 place-items-center rounded-full border border-line text-transparent group-data-[ok=true]:border-transparent group-data-[ok=true]:bg-success-ink group-data-[ok=true]:text-white">
                                <flux:icon.check variant="micro" class="size-3" />
                            </span>
                            {{ __(':min or more characters', ['min' => $reg->passwordMin]) }}
                        </li>
                        <li data-rule="mix" class="group flex items-center gap-2 data-[ok=true]:text-success-ink">
                            <span aria-hidden="true" class="grid size-4 shrink-0 place-items-center rounded-full border border-line text-transparent group-data-[ok=true]:border-transparent group-data-[ok=true]:bg-success-ink group-data-[ok=true]:text-white">
                                <flux:icon.check variant="micro" class="size-3" />
                            </span>
                            {{ __('Upper and lower case letters and a number, or 16+ characters') }}
                        </li>
                    </ul>
                </div>

                <!-- Confirm Password -->
                <flux:input
                    name="password_confirmation"
                    :label="__('Confirm password')"
                    type="password"
                    required
                    maxlength="64"
                    autocomplete="new-password"
                    :placeholder="__('Repeat your password')"
                    viewable
                />

                @if ($reg->referralEnabled)
                    <!-- Referral code -->
                    <details class="group rounded-2xl border border-line bg-surface" @if (old('referral_code', $reg->referralCode)) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium [&::-webkit-details-marker]:hidden">
                            <span class="inline-flex items-center gap-2">
                                <flux:icon.gift class="size-4 text-primary-ink" />
                                {{ __('Have a referral code?') }}
                                <span class="text-xs font-normal text-muted">{{ __('(optional)') }}</span>
                            </span>
                            <flux:icon.chevron-down class="size-4 text-muted transition group-open:rotate-180" />
                        </summary>
                        <div class="border-t border-line px-4 py-4">
                            <flux:input
                                name="referral_code"
                                :label="__('Referral code')"
                                :value="old('referral_code', $reg->referralCode)"
                                type="text"
                                maxlength="20"
                                autocomplete="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                :placeholder="__('e.g. ABCD2345')"
                            />
                        </div>
                    </details>
                @endif

                <!-- Bot check -->
                @if ($reg->captcha)
                    <div class="flex max-w-full justify-center overflow-x-auto">
                        <x-auth.captcha :provider="$reg->captcha" />
                    </div>
                @endif

                <!-- Agreements -->
                <div class="flex flex-col gap-3">
                    <fieldset class="min-w-0 overflow-hidden rounded-2xl border border-line bg-surface">
                        <legend class="sr-only">{{ __('Required agreements') }}</legend>

                        <div class="flex items-center gap-2 border-b border-line bg-surface-2 px-4 py-2.5">
                            <flux:icon.shield-check class="size-4 text-primary-ink" />
                            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">{{ __('Required to continue') }}</p>
                        </div>

                        <div class="divide-y divide-line">
                            @if ($reg->requireTerms)
                                <div class="px-4 py-3.5">
                                    <flux:field variant="inline">
                                        <flux:checkbox name="terms" value="1" :checked="(bool) old('terms')" required />
                                        <flux:label>
                                            {{ __('I agree to the') }}
                                            <a href="{{ $reg->termsUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-ink underline-offset-2 hover:underline">{{ __('Terms of Service') }}</a>
                                        </flux:label>
                                        <flux:error name="terms" />
                                    </flux:field>
                                </div>
                            @endif

                            <div class="px-4 py-3.5">
                                <flux:field variant="inline">
                                    <flux:checkbox name="privacy" value="1" :checked="(bool) old('privacy')" required />
                                    <flux:label>
                                        {{ __('I have read and accept the') }}
                                        <a href="{{ $reg->privacyUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary-ink underline-offset-2 hover:underline">{{ __('Privacy Policy') }}</a>,
                                        {{ __('and I understand how Greenland collects and uses my data.') }}
                                    </flux:label>
                                    <flux:error name="privacy" />
                                </flux:field>
                            </div>

                            @if ($reg->requireAge)
                                <div class="px-4 py-3.5">
                                    <flux:field variant="inline">
                                        <flux:checkbox name="age_confirmation" value="1" :checked="(bool) old('age_confirmation')" required />
                                        <flux:label>{{ __('I confirm that I am at least :age years old.', ['age' => $reg->minAge]) }}</flux:label>
                                        <flux:error name="age_confirmation" />
                                    </flux:field>
                                </div>
                            @endif
                        </div>
                    </fieldset>

                    <div class="rounded-2xl border border-dashed border-line px-4 py-3.5">
                        <flux:field variant="inline">
                            <flux:checkbox name="marketing" value="1" :checked="(bool) old('marketing')" />
                            <flux:label>
                                {{ __('Send me product news and offers by email.') }}
                                <span class="ms-1 rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-semibold text-muted">{{ __('Optional') }}</span>
                            </flux:label>
                        </flux:field>
                    </div>
                </div>

                <flux:button
                    id="register-submit"
                    type="submit"
                    variant="primary"
                    icon:trailing="arrow-right"
                    class="h-12! w-full text-base"
                    data-test="register-user-button"
                >
                    {{ __('Create account') }}
                </flux:button>
            </form>

            <script>
                (() => {
                    const form = document.getElementById('register-form');
                    if (!form) return;

                    const submit = document.getElementById('register-submit');
                    const needsCaptcha = form.dataset.captcha === '1';
                    const min = parseInt(form.dataset.min, 10) || 10;

                    const setReady = (ready) => { if (submit) submit.disabled = !ready; };

                    // The CAPTCHA widget calls these. Without JavaScript the server still enforces everything.
                    window.grCaptchaSolved = () => setReady(true);
                    window.grCaptchaExpired = () => setReady(false);
                    if (needsCaptcha) setReady(false);

                    // Prevent double submits.
                    form.addEventListener('submit', (event) => {
                        if (form.dataset.submitted === '1') { event.preventDefault(); return; }
                        form.dataset.submitted = '1';
                        setTimeout(() => { if (submit) submit.disabled = true; }, 0);
                    });
                    window.addEventListener('pageshow', (event) => {
                        if (event.persisted) { form.dataset.submitted = ''; setReady(!needsCaptcha); }
                    });

                    // Usernames are lower-case.
                    const username = form.querySelector('[name="username"]');
                    if (username) username.addEventListener('input', () => { username.value = username.value.toLowerCase().replace(/\s+/g, ''); });

                    // Live password checklist (the server is the real judge).
                    // The check icon is drawn by CSS from data-ok, so JS only sets that flag.
                    const password = form.querySelector('[name="password"]');
                    const rules = document.getElementById('password-rules');
                    if (password && rules) {
                        const mark = (name, ok) => {
                            const row = rules.querySelector('[data-rule="' + name + '"]');
                            if (row) row.dataset.ok = ok ? 'true' : 'false';
                        };
                        password.addEventListener('input', () => {
                            const value = password.value;
                            const mixed = /[a-z]/.test(value) && /[A-Z]/.test(value) && /\d/.test(value);
                            mark('length', value.length >= min);
                            mark('mix', mixed || value.length >= 16);
                        });
                    }
                })();
            </script>
        @endif

        <p class="text-center text-sm text-muted">
            {{ __('Already have an account?') }}
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </p>
    </div>
</x-layouts::auth>