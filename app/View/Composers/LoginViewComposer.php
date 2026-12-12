<?php

namespace App\View\Composers;

use App\Services\Captcha\CaptchaRegistry;
use App\Services\Login\LoginChallenge;
use App\Services\Login\LoginThrottle;
use App\Support\Login\LoginSettings;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use Illuminate\View\View;

/** Prepares everything the login page needs, so the Blade file stays presentation-only. */
class LoginViewComposer
{
    public function __construct(
        private LoginSettings $settings,
        private LoginThrottle $throttle,
        private LoginChallenge $challenge,
        private CaptchaRegistry $captcha,
    ) {
    }

    public function compose(View $view): void
    {
        $ctx = RegistrationContext::fromRequest(request());
        $old = old('email');
        $email = is_string($old) ? EmailPolicy::normalize($old) : '';

        $needsCaptcha = $this->settings->captchaMode() !== 'off'
            && (session('login.captcha') || $this->throttle->captchaRequired($ctx, $email));

        $provider = $needsCaptcha ? $this->captcha->active() : null;

        $view->with('login', (object) [
            'honeypot'       => (string) config('login.honeypot_field'),
            'challengeField' => (string) config('login.challenge_field'),
            'token'          => $this->challenge->issue($provider?->slug()),
            'captcha'        => $provider,
            'allowRemember'  => $this->settings->allowRemember(),
        ]);
    }
}