<?php

namespace App\Models\Concerns;

use LogicException;

/** Append-only rows: ledger entries, state transitions, audits. Corrections are new rows. */
trait ImmutableRecord
{
    protected static function bootImmutableRecord(): void
    {
        static::updating(fn () => throw new LogicException(static::class . ' is immutable.'));
        static::deleting(fn () => throw new LogicException(static::class . ' cannot be deleted.'));
    }
}