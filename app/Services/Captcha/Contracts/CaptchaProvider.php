<?php

namespace App\Services\Captcha\Contracts;

use App\Services\Captcha\CaptchaResult;

interface CaptchaProvider
{
    public function slug(): string;

    public function label(): string;

    /** False when the site key or secret is missing from .env. */
    public function isConfigured(): bool;

    public function siteKey(): string;

    public function scriptUrl(): string;

    /** Name of the form field the widget adds with its token. */
    public function responseField(): string;

    public function widgetClass(): string;

    public function verify(string $token, ?string $ip): CaptchaResult;
}