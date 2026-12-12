<?php

namespace App\Models;

use App\Enums\NavigationMenuPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NavigationMenu extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'placement' => NavigationMenuPlacement::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<NavigationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(NavigationItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
