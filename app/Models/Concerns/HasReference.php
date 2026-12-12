<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Human-readable unique reference such as DEP-250115-8F3K2LQ9. */
trait HasReference
{
    abstract protected static function referencePrefix(): string;

    public static function bootHasReference(): void
    {
        static::creating(function ($model): void {
            $model->reference ??= static::generateReference();
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = static::referencePrefix().'-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public static function findByReference(string $reference): ?static
    {
        return static::query()->where('reference', $reference)->first();
    }
}