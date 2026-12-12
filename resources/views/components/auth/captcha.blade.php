@props(['provider' => null])

@if ($provider)
    <div class="flex flex-col gap-2">
        <div
            class="{{ $provider->widgetClass() }}"
            data-sitekey="{{ $provider->siteKey() }}"
            data-callback="grCaptchaSolved"
            data-expired-callback="grCaptchaExpired"
            data-error-callback="grCaptchaExpired"
        ></div>

        <p class="text-xs text-zinc-500 dark:text-zinc-400">
            {{ __('If the check does not appear, turn off content blockers for this page and reload it.') }}
        </p>

        <noscript>
            <p class="text-sm text-red-600">{{ __('Please enable JavaScript to complete the security check.') }}</p>
        </noscript>
    </div>

    @once
        <script src="{{ $provider->scriptUrl() }}" async defer></script>
    @endonce
@endif