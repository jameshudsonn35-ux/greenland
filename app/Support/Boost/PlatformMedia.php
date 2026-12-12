<?php

namespace App\Support\Boost;

use Illuminate\Support\Facades\Storage;

/** Turns a stored media value into a safe image URL, and only allows icon names we know exist. */
final class PlatformMedia
{
    /** Heroicon names that exist in Flux. */
    public const ICONS = ['camera', 'musical-note', 'play', 'users', 'at-symbol', 'paper-airplane', 'briefcase', 'chat-bubble-oval-left', 'bookmark', 'video-camera', 'share', 'globe-alt'];

    public static function platformImageUrl(?string $code): ?string
    {
        $code = strtolower(trim((string) $code));

        if (preg_match('/^[a-z0-9][a-z0-9-]{0,39}$/', $code) !== 1) {
            return null;
        }

        $filenames = $code === 'x' ? ['X-icon', 'x-icon', 'x'] : [$code];

        foreach ($filenames as $filename) {
            foreach ((array) config('boost.images.extensions', ['png', 'svg', 'webp', 'jpg', 'jpeg']) as $extension) {
                if (! is_string($extension) || preg_match('/^[a-z0-9]{2,5}$/i', $extension) !== 1) {
                    continue;
                }

                $path = "storage/social/{$filename}.{$extension}";

                if (is_file(public_path($path))) {
                    return asset($path);
                }
            }
        }

        return null;
    }

    public static function shortName(?string $code, ?string $name = null): string
    {
        return match (strtolower(trim((string) $code))) {
            'instagram' => 'IG',
            'tiktok' => 'TT',
            'youtube' => 'YT',
            'facebook' => 'FB',
            'x' => 'X',
            'telegram' => 'TG',
            'linkedin' => 'IN',
            'snapchat' => 'SC',
            'pinterest' => 'PIN',
            'twitch' => 'TW',
            default => mb_strtoupper(mb_substr(trim((string) ($name ?: $code)), 0, 3)),
        };
    }

    public static function icon(?string $name): ?string
    {
        return in_array($name, self::ICONS, true) ? $name : null;
    }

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

    public static function hex(?string $color): ?string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $color) === 1 ? $color : null;
    }
}