<?php

use App\Services\Captcha\Adapters\HCaptchaAdapter;
use App\Services\Captcha\Adapters\RecaptchaAdapter;
use App\Services\Captcha\Adapters\TurnstileAdapter;

return [
    'timeout' => 8,

    // When NO provider is configured, these environments may skip the check (so development works).
    // Production is never listed: with no provider configured, registration closes.
    'bypass_environments' => ['local', 'testing'],

    // Also require the provider-reported hostname to equal APP_URL's host. Leave off for local dev.
    'enforce_hostname' => (bool) env('CAPTCHA_ENFORCE_HOSTNAME', false),

    // Used only if the providers table has no bot_protection rows yet.
    'order' => ['turnstile', 'hcaptcha', 'recaptcha'],

    'adapters' => [
        'turnstile' => TurnstileAdapter::class,
        'hcaptcha'  => HCaptchaAdapter::class,
        'recaptcha' => RecaptchaAdapter::class,
    ],

    // Keys are read from .env HERE (config files may call env(); application code must not).
    'providers' => [
        'turnstile' => [
            'label' => 'Cloudflare Turnstile',
            'site_key' => env('TURNSTILE_SITE_KEY'),
            'secret' => env('TURNSTILE_SECRET_KEY'),
            'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'script_url' => 'https://challenges.cloudflare.com/turnstile/v0/api.js',
            'field' => 'cf-turnstile-response',
            'widget_class' => 'cf-turnstile',
        ],
        'hcaptcha' => [
            'label' => 'hCaptcha',
            'site_key' => env('HCAPTCHA_SITE_KEY'),
            'secret' => env('HCAPTCHA_SECRET_KEY'),
            'verify_url' => 'https://api.hcaptcha.com/siteverify',
            'script_url' => 'https://js.hcaptcha.com/1/api.js',
            'field' => 'h-captcha-response',
            'widget_class' => 'h-captcha',
        ],
        'recaptcha' => [
            'label' => 'Google reCAPTCHA v2',
            'site_key' => env('RECAPTCHA_SITE_KEY'),
            'secret' => env('RECAPTCHA_SECRET_KEY'),
            'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
            'script_url' => 'https://www.google.com/recaptcha/api.js',
            'field' => 'g-recaptcha-response',
            'widget_class' => 'g-recaptcha',
        ],
    ],
];