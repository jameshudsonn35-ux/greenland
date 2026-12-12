<?php

namespace App\Models\Concerns;

use App\Models\NumberActivation;
use App\Models\NumberRental;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToActivationOrRental
{
    protected static function bootBelongsToActivationOrRental(): void
    {
        static::saving(function (Model $record): void {
            $hasActivation = $record->getAttribute('number_activation_id') !== null;
            $hasRental = $record->getAttribute('number_rental_id') !== null;

            if ($hasActivation === $hasRental) {
                throw new LogicException('A number record must belong to exactly one activation or rental.');
            }
        });
    }

    public function activation(): BelongsTo
    {
        return $this->belongsTo(NumberActivation::class, 'number_activation_id');
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(NumberRental::class, 'number_rental_id');
    }

    public function subject(): NumberActivation|NumberRental|null
    {
        if ($this->getAttribute('number_activation_id') !== null) {
            return $this->activation;
        }

        if ($this->getAttribute('number_rental_id') !== null) {
            return $this->rental;
        }

        return null;
    }
}
