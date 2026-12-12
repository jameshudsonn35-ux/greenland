<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageSection extends Model
{
    protected static function booted(): void
    {
        static::saved(function (PageSection $section): void {
            $page = $section->page()->first();

            if ($page === null) {
                return;
            }

            if ($section->wasRecentlyCreated) {
                $page->appendSectionId((int) $section->getKey());
            } elseif ($section->wasChanged('sort_order')) {
                $page->syncSectionIdsFromSortOrder();
            }
        });

        static::deleted(function (PageSection $section): void {
            $section->page()->first()?->removeSectionId((int) $section->getKey());
        });
    }

    protected $fillable = [
        'page_id', 'key', 'title', 'subtitle', 'image', 'data',
        'layout', 'background', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['data' => 'array', 'is_active' => 'boolean'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PageSectionItem::class)->orderBy('sort_order');
    }

    public function activeItems(): HasMany
    {
        return $this->items()->where('is_active', true);
    }
}
