<?php

namespace App\Models;

use App\Enums\StoryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Story extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'public_id', 'views_count'];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoryStatus::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Story $story): void {
            $story->public_id ??= (string) Str::ulid();
            $story->published_at ??= now();
            $story->expires_at ??= $story->published_at->copy()->addHours(24);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function storyViews(): HasMany
    {
        return $this->hasMany(StoryView::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query
            ->where('status', StoryStatus::Active)
            ->where('published_at', '<=', now())
            ->where('expires_at', '>', now());
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : null;
    }

    public function getSafeBackgroundAttribute(): string
    {
        $background = (string) $this->background;

        return preg_match('/^linear-gradient\(\d{1,3}deg(,\s*#[0-9a-fA-F]{3,8}){2,3}\)$/', $background)
            ? $background
            : 'linear-gradient(135deg,#16a34a,#065f09)';
    }
}
