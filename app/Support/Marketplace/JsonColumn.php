<?php

namespace App\Support\Marketplace;

use Illuminate\Database\Eloquent\Model;

final class JsonColumn
{
    /** Pass an array when the model casts the column, otherwise a JSON string. */
    public static function encode(Model $model, string $key, array $value): array|string
    {
        return $model->hasCast($key) ? $value : json_encode($value, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    public static function decode(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}