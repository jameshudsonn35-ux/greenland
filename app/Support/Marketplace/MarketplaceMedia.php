<?php

namespace App\Support\Marketplace;

use Illuminate\Support\Facades\Storage;

/** Turns stored media values into safe image URLs. Rejects anything that is not a storage path or an https URL. */
final class MarketplaceMedia
{
    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }

        if (preg_match('#^https://#i', $path) === 1) {
            return $path;
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) === 1 || str_starts_with($path, '//')) {
            return null; // http:, data:, javascript:, protocol-relative
        }

        return Storage::disk((string) config('marketplace.disk', 'public'))->url(ltrim($path, '/'));
    }

    /** Images only: marketplace UI shows pictures, never icons or emoji. */
    public static function forRow(object $row): ?string
    {
        return ($row->media_type ?? 'none') === 'image' ? self::url($row->image ?? null) : null;
    }
}