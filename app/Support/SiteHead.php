<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteHead
{
    private const FONT_WEIGHTS = '400,500,600,700,800';

    public const THEME_STORAGE_KEY = 'flux.appearance';

    public function siteName(): string
    {
        $name = trim($this->stringSetting('site.name', (string) config('app.name', 'Greenland')));

        return $name !== '' ? $name : (string) config('app.name', 'Greenland');
    }

    public function fullTitle(?string $title): string
    {
        if (blank($title)) {
            return $this->siteName();
        }

        $template = $this->stringSetting('seo.title_template', '{page} | {site_name}');

        if (blank($template)) {
            $template = '{page} | {site_name}';
        }

        return strtr($template, [
            '{page}' => trim($title),
            '{site_name}' => $this->siteName(),
        ]);
    }

    public function description(?string $description): string
    {
        if (filled($description)) {
            return $description;
        }

        return $this->stringSetting(
            'seo.default_description',
            $this->stringSetting('site.description', '')
        );
    }

    public function robots(?string $robots): string
    {
        if (! app()->isProduction()) {
            return 'noindex,nofollow';
        }

        $value = strtolower(str_replace(' ', '', $robots ?: $this->stringSetting('seo.default_robots', 'index,follow')));

        return in_array($value, ['index,follow', 'noindex,nofollow'], true)
            ? $value
            : 'index,follow';
    }

    public function asset(string $key): ?string
    {
        $value = setting_public($key);

        return is_string($value) ? $this->assetUrl($value) : null;
    }

    public function assetUrl(?string $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        $value = trim($value);
        $parts = parse_url($value);

        if ($parts === false) {
            return null;
        }

        if (isset($parts['scheme'])) {
            if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true) || empty($parts['host'])) {
                return null;
            }

            return $value;
        }

        if (Str::startsWith($value, '//')) {
            return null;
        }

        return Str::startsWith($value, '/')
            ? $value
            : Storage::url($value);
    }

    public function primary(): string
    {
        return ThemeCss::color('theme.primary_color', '#16a34a');
    }

    public function chromeDark(): string
    {
        return ThemeCss::color('theme.background_color_dark', '#080e18');
    }

    public function fontFamily(): string
    {
        $font = trim($this->stringSetting('theme.font_family', 'Plus Jakarta Sans'));

        return in_array($font, ['Plus Jakarta Sans', 'Inter', 'system-ui'], true)
            ? $font
            : 'Plus Jakarta Sans';
    }

    public function fontStack(): string
    {
        return match ($this->fontFamily()) {
            'Inter' => "'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
            'system-ui' => 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
            default => "'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
        };
    }

    public function fontUrl(): ?string
    {
        $font = $this->fontFamily();

        if ($font === 'system-ui') {
            return null;
        }

        return 'https://fonts.bunny.net/css?family='
            .Str::slug($font).':'.self::FONT_WEIGHTS.'&display=swap';
    }

    public function defaultTheme(): string
    {
        $theme = $this->stringSetting('theme.default_mode', 'light');

        return in_array($theme, ['light', 'dark', 'system'], true) ? $theme : 'light';
    }

    public function themeLocked(): bool
    {
        $value = setting_public('theme.allow_user_switch', true);

        if (is_bool($value)) {
            return ! $value;
        }

        if (! is_scalar($value)) {
            return false;
        }

        $allowSwitch = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $allowSwitch === null ? false : ! $allowSwitch;
    }

    public function verificationToken(): string
    {
        return trim($this->stringSetting('seo.google_site_verification', ''));
    }

    public function twitterHandle(): string
    {
        $handle = trim($this->stringSetting('seo.twitter_handle', ''));

        if ($handle === '') {
            return '';
        }

        return Str::startsWith($handle, '@') ? $handle : '@'.$handle;
    }

    public function nonce(): ?string
    {
        return function_exists('csp_nonce') ? csp_nonce() : null;
    }

    private function stringSetting(string $key, string $default): string
    {
        $value = setting_public($key, $default);

        return is_string($value) ? $value : $default;
    }
}
