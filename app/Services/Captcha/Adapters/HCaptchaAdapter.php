<?php

namespace App\Services\Captcha\Adapters;

class HCaptchaAdapter extends AbstractCaptchaAdapter
{
    public function slug(): string
    {
        return 'hcaptcha';
    }

    protected function extraFields(): array
    {
        return ['sitekey' => $this->siteKey()];
    }
}