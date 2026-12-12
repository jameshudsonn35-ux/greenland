<?php

namespace App\Services\Referrals;

final class ReferralLinks
{
    /** Template placeholders: {url} (site root) and {code}. */
    public function url(string $code): string
    {
        $template = (string) config('greenland.referrals.link_template', '{url}/register?ref={code}');

        return str_replace(['{url}', '{code}'], [rtrim(url('/'), '/'), rawurlencode($code)], $template);
    }

    public function message(): string
    {
        return __('Join me on :app and get started with digital services in minutes.', [
            'app' => config('app.name', 'Greenland'),
        ]);
    }

    /** @return array{whatsapp: string, telegram: string, x: string, email: string} */
    public function shareUrls(string $link, string $message): array
    {
        return [
            'whatsapp' => 'https://wa.me/?text='.rawurlencode($message.' '.$link),
            'telegram' => 'https://t.me/share/url?url='.rawurlencode($link).'&text='.rawurlencode($message),
            'x' => 'https://x.com/intent/post?text='.rawurlencode($message).'&url='.rawurlencode($link),
            'email' => 'mailto:?subject='.rawurlencode(__('Join me on :app', ['app' => config('app.name', 'Greenland')]))
                .'&body='.rawurlencode($message."\n\n".$link),
        ];
    }
}