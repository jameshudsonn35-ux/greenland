<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $question
 * @property string $answer
 * @property string $locale
 * @property bool $is_published
 * @property bool $is_featured
 * @property int $helpful_count
 * @property int $not_helpful_count
 */
class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'category', 'question', 'answer', 'locale', 'is_published', 'is_featured', 'sort_order',
        'views', 'helpful_count', 'not_helpful_count',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'views' => 'integer',
            'helpful_count' => 'integer',
            'not_helpful_count' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeInLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    public function scopeInCategory(Builder $query, ?string $category): Builder
    {
        return $category === null ? $query : $query->where('category', $category);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(fn (Builder $q) => $q->where('question', 'like', $like)->orWhere('answer', 'like', $like));
    }

    public function recordView(): void
    {
        $this->increment('views');
    }

    public function vote(bool $helpful): void
    {
        $this->increment($helpful ? 'helpful_count' : 'not_helpful_count');
    }

    /** 0-100, or null when nobody has voted. */
    public function helpfulPercent(): ?int
    {
        $total = $this->helpful_count + $this->not_helpful_count;

        return $total === 0 ? null : (int) round($this->helpful_count / $total * 100);
    }
}
