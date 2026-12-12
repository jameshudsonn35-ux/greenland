<?php

namespace App\Services\Captcha\Adapters;

class TurnstileAdapter extends AbstractCaptchaAdapter
{
    public function slug(): string
    {
        return 'turnstile';
    }
}