<?php

namespace App\Services\Captcha\Adapters;

/** Google reCAPTCHA v2 (checkbox). v3 needs score handling and is not covered here. */
class RecaptchaAdapter extends AbstractCaptchaAdapter
{
    public function slug(): string
    {
        return 'recaptcha';
    }
}