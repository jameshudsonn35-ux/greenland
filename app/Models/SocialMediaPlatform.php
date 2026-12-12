<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialMediaPlatform extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function services(): HasMany
    {
        return $this->hasMany(SocialMediaService::class);
    }
}
