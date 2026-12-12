<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopupOperator extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function providerOperators(): HasMany
    {
        return $this->hasMany(TopupProviderOperator::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(TopupProduct::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(TopupOrder::class);
    }
}
