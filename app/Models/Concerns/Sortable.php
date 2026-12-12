<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Sortable
{
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy($this->qualifyColumn('sort_order'))
            ->orderBy($this->qualifyColumn($this->getKeyName()));
    }

    /** @param array<string, mixed> $where Scope the sequence, e.g. ['page_id' => 3] */
    public static function nextSortOrder(array $where = []): int
    {
        return ((int) static::query()->where($where)->max('sort_order')) + 1;
    }
}