<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'image',
        'type',
        'template',
        'content',
        'sections_id',
        'meta_title',
        'meta_description',
        'og_image',
        'canonical_url',
        'meta_keywords',
        'no_index',
        'show_in_navigation',
        'show_in_footer',
        'nav_order',
        'is_published',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'sections_id' => 'array',
            'meta_keywords' => 'array',
            'no_index' => 'boolean',
            'show_in_navigation' => 'boolean',
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeSections(): HasMany
    {
        return $this->sections()->where('is_active', true);
    }

    /**
     * @return Collection<int, PageSection>
     */
    public function orderedSections(bool $activeOnly = true): Collection
    {
        $sections = $this->sections()->get();

        if ($activeOnly) {
            $sections = $sections->where('is_active', true);
        }

        $orderedIds = collect($this->sections_id ?? [])
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (int|string $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($orderedIds === []) {
            return $sections->values();
        }

        $positions = array_flip($orderedIds);

        return $sections
            ->sort(function (PageSection $left, PageSection $right) use ($positions): int {
                $leftPosition = $positions[$left->getKey()] ?? null;
                $rightPosition = $positions[$right->getKey()] ?? null;

                if ($leftPosition !== null || $rightPosition !== null) {
                    if ($leftPosition === null) {
                        return 1;
                    }

                    if ($rightPosition === null) {
                        return -1;
                    }

                    return $leftPosition <=> $rightPosition;
                }

                return [$left->sort_order, $left->getKey()] <=> [$right->sort_order, $right->getKey()];
            })
            ->values();
    }

    public function syncSectionIdsFromSortOrder(): void
    {
        if ($this->sections_id !== null && $this->sections_id !== []) {
            return;
        }

        $sectionIds = $this->sections()->pluck('id')->all();

        if ($sectionIds !== $this->sections_id) {
            $this->forceFill(['sections_id' => $sectionIds])->saveQuietly();
        }
    }

    public function appendSectionId(int $sectionId): void
    {
        $sectionIds = array_values(array_map('intval', $this->sections_id ?? []));

        if (! in_array($sectionId, $sectionIds, true)) {
            $sectionIds[] = $sectionId;
            $this->forceFill(['sections_id' => $sectionIds])->saveQuietly();
        }
    }

    public function removeSectionId(int $sectionId): void
    {
        $sectionIds = array_values(array_filter(
            array_map('intval', $this->sections_id ?? []),
            fn (int $id): bool => $id !== $sectionId,
        ));

        if ($sectionIds !== $this->sections_id) {
            $this->forceFill(['sections_id' => $sectionIds])->saveQuietly();
        }
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
