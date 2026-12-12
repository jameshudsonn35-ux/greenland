<?php

namespace App\Models;

use App\Enums\GiftOptionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GiftOptionGroup extends Model
{
    protected $fillable = ['gift_id', 'name', 'type', 'is_required', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => GiftOptionType::class, 'is_required' => 'boolean'];
    }

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(GiftOptionValue::class)->orderBy('sort_order')->orderBy('id');
    }
}
