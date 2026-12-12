<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * For tables that used $table->displayMedia().
 * Usage in views/API: $model->display  => ['type','url','icon','glyph','color','alt']
 */
trait HasDisplayMedia
{
    public function getDisplayAttribute(): array
    {
        $url = null;
        if ($this->image) {
            if (preg_match('#^https?://#i', $this->image)) {
                $url = $this->image;
            } else {
                $url = Storage::disk('public')->url($this->image);
                $publicUrl = config('filesystems.disks.public.url');

                if (
                    config('filesystems.disks.public.driver') === 'local'
                    && is_string($publicUrl)
                    && $this->publicDiskUsesApplicationOrigin($publicUrl)
                ) {
                    $path = parse_url($url, PHP_URL_PATH);

                    if (is_string($path) && $path !== '') {
                        $url = asset(ltrim($path, '/'));
                    }
                }
            }
        }

        // Fall back gracefully if media_type says one thing but the data is missing.
        $type = $this->media_type ?? 'none';
        if ($type === 'image' && ! $url) {
            $type = $this->icon ? 'icon' : ($this->glyph ? 'glyph' : 'none');
        }

        return [
            'type' => $type,
            'url' => $url,
            'icon' => $this->icon,
            'glyph' => $this->glyph,
            'color' => $this->color,
            'alt' => $this->image_alt ?? ($this->name ?? $this->title ?? null),
        ];
    }

    private function publicDiskUsesApplicationOrigin(string $url): bool
    {
        $applicationUrl = (string) config('app.url');

        foreach ([PHP_URL_SCHEME, PHP_URL_HOST, PHP_URL_PORT] as $component) {
            if (parse_url($url, $component) !== parse_url($applicationUrl, $component)) {
                return false;
            }
        }

        return true;
    }
}
