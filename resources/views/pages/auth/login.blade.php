<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-8">
        <x-auth-header
            :eyebrow="__('Log in')"
            :title="__('Welcome')"
            :accent="__('back.')"
            :description="__('Enter your email and password to access your account.')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form
            id="login-form"
            method="POST"
            action="{{ route('login.store') }}"
            data-captcha="{{ $login->captcha ? '1' : '0' }}"
            class="flex flex-col gap-5 [&_input:not([type=checkbox])]:h-12"
        >
            @csrf

            {{-- Bait field: real people never see or fill it. Bots do. --}}
            <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
                <label>
                    {{ __('Leave this field empty') }}
                    <input type="text" name="{{ $login->honeypot }}" value="" tabindex="-1" autocomplete="off">
                </label>
            </div>

            {{-- Single-use form token (verified on the server). --}}
            <input type="hidden" name="{{ $login->challengeField }}" value="{{ $login->token }}">

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                maxlength="190"
                autocomplete="email"
                autocapitalize="none"
                spellcheck="false"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                maxlength="256"
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <!-- Remember me + forgot password -->
            <div class="flex items-center justify-between gap-4">
                @if ($login->allowRemember)
                    <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />
                @else
                    <span></span>
                @endif

                @if (Route::has('password.request'))
                    <flux:link class="text-sm" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Bot check (appears only when needed) -->
            <x-auth.captcha :provider="$login->captcha" />

            <flux:button
                id="login-submit"
                variant="primary"
                type="submit"
                icon:trailing="arrow-right"
                class="h-12! w-full text-base"
                data-test="login-button"
            >
                {{ __('Log in') }}
            </flux:button> 
        </form>

        <p class="text-center text-sm text-muted">
            {{ __("Don't have an account?") }}
            <flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
        </p>
    </div>

    <script>
        (() => {
            const form = document.getElementById('login-form');
            if (!form) return;

            const submit = document.getElementById('login-submit');
            const needsCaptcha = form.dataset.captcha === '1';
            const setReady = (ready) => { if (submit) submit.disabled = !ready; };

            // The CAPTCHA widget calls these. Without JavaScript the server still enforces everything.
            window.grCaptchaSolved = () => setReady(true);
            window.grCaptchaExpired = () => setReady(false);
            if (needsCaptcha) setReady(false);

            // Prevent double submits (each page load has exactly one single-use token).
            form.addEventListener('submit', (event) => {
                if (form.dataset.submitted === '1') { event.preventDefault(); return; }
                form.dataset.submitted = '1';
                setTimeout(() => { if (submit) submit.disabled = true; }, 0);
            });
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) { window.location.reload(); }   // a restored page holds a used token
            });
        })();
    </script>
</x-layouts::auth>