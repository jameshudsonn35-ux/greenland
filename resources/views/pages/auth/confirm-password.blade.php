<x-layouts::app :title="__('Confirm password')">
    <div class="mx-auto w-full max-w-2xl px-4 py-6 sm:px-6 sm:py-10">
        <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft" aria-labelledby="confirm-password-title">
            <header class="relative isolate overflow-hidden bg-gradient-to-br from-emerald-800 via-green-700 to-emerald-500 px-5 py-7 text-white sm:px-8 sm:py-8">
                <div class="pointer-events-none absolute -right-12 -top-20 size-56 rounded-full border-[24px] border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-3 -top-12 size-40 rounded-full border border-white/20" aria-hidden="true"></div>

                <div class="relative flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/20">
                        <flux:icon.shield-check class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/75">{{ __('Security check') }}</p>
                        <h1 id="confirm-password-title" class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ __('Confirm your password') }}</h1>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-white/80">
                            {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
                        </p>
                    </div>
                </div>
            </header>

            <div class="space-y-6 p-5 sm:p-8">
                <x-auth-session-status class="text-center" :status="session('status')" />

                <x-passkey-verify
                    options-route="passkey.confirm-options"
                    submit-route="passkey.confirm"
                    :label="__('Confirm with passkey')"
                    :loading-label="__('Confirming...')"
                    :separator="__('Or confirm with password')"
                />

                <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5 [&_input:not([type=checkbox])]:h-12">
                    @csrf

                    <flux:input
                        name="password"
                        :label="__('Password')"
                        type="password"
                        required
                        autocomplete="current-password"
                        :placeholder="__('Password')"
                        viewable
                    />

                    <flux:button variant="primary" type="submit" class="h-12! w-full text-base" data-test="confirm-password-button">
                        {{ __('Confirm') }}
                    </flux:button>
                </form>
            </div>
        </section>
    </div>
</x-layouts::app>
