<?php

namespace App\Services\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Enums\NumberMessageSource;
use App\Models\NumberActivation;
use App\Models\NumberActivationEvent;
use App\Models\NumberMessage;
use App\Models\NumberRental;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

class NumberMessageRecorder
{
    public function __construct(private readonly NumberTransitionService $transitions) {}

    public function recordForActivation(
        NumberActivation $activation,
        NumberMessageSource $source,
        ?string $providerMessageRef,
        ?string $sender,
        ?string $body,
        ?string $code,
        DateTimeInterface $receivedAt,
    ): ?NumberMessage {
        return DB::transaction(function () use ($activation, $source, $providerMessageRef, $sender, $body, $code, $receivedAt): ?NumberMessage {
            $lockedActivation = NumberActivation::query()->lockForUpdate()->findOrFail($activation->getKey());

            return $this->record($lockedActivation, $source, $providerMessageRef, $sender, $body, $code, $receivedAt);
        });
    }

    public function recordForRental(
        NumberRental $rental,
        NumberMessageSource $source,
        ?string $providerMessageRef,
        ?string $sender,
        ?string $body,
        ?string $code,
        DateTimeInterface $receivedAt,
    ): ?NumberMessage {
        return DB::transaction(function () use ($rental, $source, $providerMessageRef, $sender, $body, $code, $receivedAt): ?NumberMessage {
            $lockedRental = NumberRental::query()->lockForUpdate()->findOrFail($rental->getKey());

            return $this->record($lockedRental, $source, $providerMessageRef, $sender, $body, $code, $receivedAt);
        });
    }

    private function record(
        NumberActivation|NumberRental $subject,
        NumberMessageSource $source,
        ?string $providerMessageRef,
        ?string $sender,
        ?string $body,
        ?string $code,
        DateTimeInterface $receivedAt,
    ): ?NumberMessage {
        $foreignKey = $subject instanceof NumberActivation ? 'number_activation_id' : 'number_rental_id';
        $contentHash = NumberMessage::contentHash($code, $body, $providerMessageRef);

        $duplicateExists = NumberMessage::query()
            ->where($foreignKey, $subject->getKey())
            ->where('content_hash', $contentHash)
            ->exists();

        if ($duplicateExists) {
            return null;
        }

        $receivedAt = CarbonImmutable::instance($receivedAt);
        $message = NumberMessage::query()->create([
            $foreignKey => $subject->getKey(),
            'provider_message_ref' => $providerMessageRef,
            'source' => $source,
            'sender' => $sender,
            'message_body' => $body,
            'code' => $code,
            'content_hash' => $contentHash,
            'received_at' => $receivedAt,
            'retention_expires_at' => $receivedAt->addDays(max(1, (int) config('numbers.message_retention_days', 30))),
        ]);

        $subject->forceFill([
            'sms_received_count' => $subject->sms_received_count + 1,
            'first_message_at' => $subject->first_message_at ?? $receivedAt,
            'last_message_at' => $receivedAt,
        ])->save();

        $eventSource = $this->eventSource($source);
        NumberActivationEvent::record($subject, NumberEventType::MessageReceived, [
            'source' => $eventSource,
            'metadata' => ['number_message_id' => $message->getKey()],
        ]);

        if (
            $subject instanceof NumberActivation
            && in_array($subject->status, [NumberActivationStatus::WaitingForSms, NumberActivationStatus::WaitingForRetry], true)
        ) {
            $this->transitions->transitionActivation($subject, NumberActivationStatus::SmsReceived, [
                'source' => $eventSource,
                'metadata' => ['number_message_id' => $message->getKey()],
            ]);
        }

        return $message;
    }

    private function eventSource(NumberMessageSource $source): NumberEventSource
    {
        return match ($source) {
            NumberMessageSource::Poll => NumberEventSource::Poller,
            NumberMessageSource::Webhook => NumberEventSource::Webhook,
            NumberMessageSource::Admin => NumberEventSource::Admin,
        };
    }
}
