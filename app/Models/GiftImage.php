<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GiftImage extends Model
{
    protected $fillable = ['gift_id', 'path', 'alt', 'sort_order'];

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
