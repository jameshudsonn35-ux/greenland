<?php

namespace App\Models;

use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Models\Concerns\BelongsToActivationOrRental;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

class NumberActivationEvent extends Model
{
    use BelongsToActivationOrRental;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'number_activation_id',
        'number_rental_id',
        'event_type',
        'from_status',
        'to_status',
        'source',
        'actor_type',
        'actor_id',
        'provider_raw_status',
        'reason_code',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => NumberEventType::class,
            'source' => NumberEventSource::class,
            'metadata' => 'array',
        ];
    }

    /**
     * @param  array{
     *     from_status?: ?string,
     *     to_status?: ?string,
     *     source?: NumberEventSource,
     *     actor_type?: ?string,
     *     actor_id?: ?int,
     *     provider_raw_status?: ?string,
     *     reason_code?: ?string,
     *     metadata?: ?array<string, mixed>
     * }  $attributes
     */
    public static function record(NumberActivation|NumberRental $subject, NumberEventType $type, array $attributes = []): static
    {
        return static::create(array_merge(
            ['source' => NumberEventSource::System],
            $attributes,
            [
                'number_activation_id' => $subject instanceof NumberActivation ? $subject->getKey() : null,
                'number_rental_id' => $subject instanceof NumberRental ? $subject->getKey() : null,
                'event_type' => $type,
            ],
        ));
    }
}
