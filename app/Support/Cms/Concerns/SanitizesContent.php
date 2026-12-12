<?php

namespace App\Support\Cms\Concerns;

/**
 * Validation helpers for CMS-driven content. Anything that ends up in an
 * attribute, inline style or URL goes through one of these first.
 */
trait SanitizesContent
{
    protected function text(mixed $value, int $max): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    /** Only hex colours: these end up in an inline style attribute. */
    protected function color(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('~^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$~i', trim($value))
            ? trim($value)
            : $fallback;
    }

    /** Local path under /public, or an http(s) URL. Any other scheme is refused. */
    protected function image(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $path = trim($value);

        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        if (preg_match('~^(?://|[a-z][a-z0-9+.\-]*:)~i', $path)) {
            return null; // protocol-relative, data:, javascript:, etc.
        }

        return asset(ltrim($path, '/'));
    }

    protected function link(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $label = $this->text($value['label'] ?? null, 40);

        if ($label === '') {
            return null;
        }

        return ['label' => $label, 'url' => $this->url($value['url'] ?? null)];
    }

    /** /path, #anchor or http(s)://. Everything else becomes "#". */
    protected function url(mixed $value): string
    {
        $url = is_string($value) ? trim($value) : '';

        return preg_match('~^(?:/(?!/)|#|https?://)~i', $url) ? $url : '#';
    }
}