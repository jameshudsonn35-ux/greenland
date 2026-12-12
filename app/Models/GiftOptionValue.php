<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftOptionValue extends Model
{
    protected $fillable = [
        'gift_option_group_id', 'label', 'price_delta_minor', 'hex_color',
        'is_default', 'is_available', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_delta_minor' => 'integer',
            'is_default' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(GiftOptionGroup::class, 'gift_option_group_id');
    }

    /** Only ever a plain #RRGGBB value reaches a style attribute. */
    public function safeHex(): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', (string) $this->hex_color) ? (string) $this->hex_color : '#9CA3AF';
    }
}