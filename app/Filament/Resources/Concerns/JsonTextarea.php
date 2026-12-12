<?php

namespace App\Filament\Resources\Concerns;

use Closure;
use Filament\Forms\Components\Textarea;
use Illuminate\Validation\ValidationException;

class JsonTextarea
{
    public static function make(string $name, string $label): Textarea
    {
        return Textarea::make($name)
            ->label($label)
            ->rows(16)
            ->formatStateUsing(fn (mixed $state): string => json_encode(
                is_array($state) ? $state : [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ))
            ->rules([
                'json',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $decoded = is_string($value) ? json_decode($value, true) : null;

                    if (! is_array($decoded)) {
                        $fail(__('The :attribute must be a JSON object or array.', ['attribute' => $attribute]));
                    }
                },
            ])
            ->dehydrateStateUsing(function (?string $state) use ($name): array {
                $decoded = json_decode($state ?? '{}', true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($decoded)) {
                    throw ValidationException::withMessages([
                        $name => __('The :attribute must be a JSON object or array.', ['attribute' => $name]),
                    ]);
                }

                return $decoded;
            })
            ->columnSpanFull();
    }
}
