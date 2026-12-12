<?php

namespace App\Support\Deposits;

use Illuminate\Support\Facades\Storage;

/** Turns the payment_gateways.logo value into a safe URL: https URL, a public/ file, or a file on the public disk. */
final class GatewayLogo
{
    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        if (preg_match('#^https://#i', $path) === 1) {
            return $path;
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) === 1 || str_starts_with($path, '//')) {
            return null;
        }

        $path = ltrim((string) preg_replace('#^public/#', '', $path), '/');

        if (is_file(public_path($path))) {
            return asset($path);
        }

        $disk = Storage::disk((string) config('marketplace.disk', 'public'));

        return $disk->exists($path) ? $disk->url($path) : null;
    }
}