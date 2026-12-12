<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Activatable
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('is_active'), false);
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function activate(): bool
    {
        return $this->forceFill(['is_active' => true])->save();
    }

    public function deactivate(): bool
    {
        return $this->forceFill(['is_active' => false])->save();
    }

    public function toggleActive(): bool
    {
        return $this->forceFill(['is_active' => ! $this->is_active])->save();
    }
}