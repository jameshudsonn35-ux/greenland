<?php

namespace App\Models\Concerns;

use Illuminate\Support\Arr;

/**
 * Dot-notation access for any array-cast JSON column (data, meta, content...).
 */
trait HasJsonColumns
{
    public function jsonGet(string $column, ?string $key = null, mixed $default = null): mixed
    {
        $value = $this->{$column} ?? [];

        return $key === null ? $value : Arr::get($value, $key, $default);
    }

    public function jsonSet(string $column, string $key, mixed $value, bool $save = false): static
    {
        $data = $this->{$column} ?? [];
        Arr::set($data, $key, $value);
        $this->{$column} = $data;

        if ($save) {
            $this->save();
        }

        return $this;
    }

    public function jsonForget(string $column, string $key, bool $save = false): static
    {
        $data = $this->{$column} ?? [];
        Arr::forget($data, $key);
        $this->{$column} = $data;

        if ($save) {
            $this->save();
        }

        return $this;
    }
}