<?php

namespace App\Services\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Enums\NumberRentalStatus;
use App\Exceptions\InvalidNumberTransitionException;
use App\Models\NumberActivation;
use App\Models\NumberActivationEvent;
use App\Models\NumberRental;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class NumberTransitionService
{
    private const ACTIVATION_ATTRIBUTES = [
        'phone_number',
        'provider_activation_ref',
        'provider_raw_status',
        'failure_code',
        'expires_at',
        'cancel_allowed_at',
        'can_get_another_sms',
        'last_polled_at',
        'next_poll_at',
        'poll_attempts',
        'risk_flag',
        'provider_order_attempt_id',
        'provider_cost',
        'provider_cost_currency',
    ];

    private const RENTAL_ATTRIBUTES = [
        'phone_number',
        'provider_rental_ref',
        'provider_raw_status',
        'failure_code',
        'expires_at',
        'starts_at',
        'last_polled_at',
        'next_poll_at',
        'poll_attempts',
        'risk_flag',
        'provider_order_attempt_id',
        'provider_cost',
        'provider_cost_currency',
        'renewal_count',
    ];

    /** @param array<string, mixed> $context */
    public function transitionActivation(
        NumberActivation $activation,
        NumberActivationStatus $to,
        array $context = []
    ): NumberActivation {
        return DB::transaction(function () use ($activation, $to, $context): NumberActivation {
            $locked = NumberActivation::query()->lockForUpdate()->findOrFail($activation->getKey());
            $from = $locked->status;

            if ($from === $to) {
                return $locked;
            }

            if (! $from->canTransitionTo($to)) {
                throw InvalidNumberTransitionException::forSubject($locked, $from->value, $to->value);
            }

            $extra = $this->whitelisted($context['attributes'] ?? [], self::ACTIVATION_ATTRIBUTES);
            $phone = $extra['phone_number'] ?? null;
            unset($extra['phone_number']);

            $locked->forceFill(['status' => $to, ...$this->activationTimestamps($locked, $to), ...$extra]);

            if ($phone !== null) {
                $locked->fillPhoneNumber((string) $phone);
            }

            if (isset($context['provider_raw_status'])) {
                $locked->provider_raw_status = $context['provider_raw_status'];
            }

            $locked->save();
            NumberActivationEvent::record(
                $locked,
                $context['event_type'] ?? $this->activationEventType($to),
                $this->eventAttributes($from->value, $to->value, $context)
            );

            return $locked;
        });
    }

    /** @param array<string, mixed> $context */
    public function transitionRental(
        NumberRental $rental,
        NumberRentalStatus $to,
        array $context = []
    ): NumberRental {
        return DB::transaction(function () use ($rental, $to, $context): NumberRental {
            $locked = NumberRental::query()->lockForUpdate()->findOrFail($rental->getKey());
            $from = $locked->status;

            if ($from === $to) {
                return $locked;
            }

            if (! $from->canTransitionTo($to)) {
                throw InvalidNumberTransitionException::forSubject($locked, $from->value, $to->value);
            }

            $extra = $this->whitelisted($context['attributes'] ?? [], self::RENTAL_ATTRIBUTES);
            $phone = $extra['phone_number'] ?? null;
            unset($extra['phone_number']);

            $locked->forceFill(['status' => $to, ...$this->rentalTimestamps($locked, $to), ...$extra]);

            if ($phone !== null) {
                $locked->fillPhoneNumber((string) $phone);
            }

            if (isset($context['provider_raw_status'])) {
                $locked->provider_raw_status = $context['provider_raw_status'];
            }

            $locked->save();
            NumberActivationEvent::record(
                $locked,
                $context['event_type'] ?? $this->rentalEventType($to),
                $this->eventAttributes($from->value, $to->value, $context)
            );

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    private function whitelisted(array $attributes, array $allowed): array
    {
        $unknown = array_diff(array_keys($attributes), $allowed);

        if ($unknown !== []) {
            throw new InvalidArgumentException('Attributes not allowed in a transition: '.implode(', ', $unknown));
        }

        return $attributes;
    }

    /** @return array<string, mixed> */
    private function activationTimestamps(NumberActivation $activation, NumberActivationStatus $to): array
    {
        $now = now();

        return match ($to) {
            NumberActivationStatus::Requesting => ['requested_at' => $activation->requested_at ?? $now],
            NumberActivationStatus::WaitingForSms => ['allocated_at' => $activation->allocated_at ?? $now],
            NumberActivationStatus::SmsReceived => [
                'first_message_at' => $activation->first_message_at ?? $now,
                'last_message_at' => $activation->last_message_at ?? $now,
            ],
            NumberActivationStatus::Completed => ['completed_at' => $now],
            NumberActivationStatus::Cancelled => ['cancelled_at' => $now],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function rentalTimestamps(NumberRental $rental, NumberRentalStatus $to): array
    {
        $now = now();

        return match ($to) {
            NumberRentalStatus::Active => [
                'allocated_at' => $rental->allocated_at ?? $now,
                'starts_at' => $rental->starts_at ?? $now,
            ],
            NumberRentalStatus::Cancelled => ['cancelled_at' => $now],
            default => [],
        };
    }

    private function activationEventType(NumberActivationStatus $to): NumberEventType
    {
        return match ($to) {
            NumberActivationStatus::Cancelled => NumberEventType::Cancelled,
            NumberActivationStatus::Completed => NumberEventType::Completed,
            NumberActivationStatus::NeedsReview => NumberEventType::ReviewFlagged,
            default => NumberEventType::StatusChanged,
        };
    }

    private function rentalEventType(NumberRentalStatus $to): NumberEventType
    {
        return match ($to) {
            NumberRentalStatus::Cancelled => NumberEventType::Cancelled,
            NumberRentalStatus::NeedsReview => NumberEventType::ReviewFlagged,
            default => NumberEventType::StatusChanged,
        };
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function eventAttributes(string $from, string $to, array $context): array
    {
        return [
            'from_status' => $from,
            'to_status' => $to,
            'source' => $context['source'] ?? NumberEventSource::System,
            'actor_type' => $context['actor_type'] ?? null,
            'actor_id' => $context['actor_id'] ?? null,
            'provider_raw_status' => $context['provider_raw_status'] ?? null,
            'reason_code' => $context['reason_code'] ?? null,
            'metadata' => $context['metadata'] ?? null,
        ];
    }
}
