<?php

use App\Enums\NumberMessageSource;
use App\Models\NumberMessage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_messages');

    Schema::create('number_messages', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('number_activation_id')->nullable();
        $table->unsignedBigInteger('number_rental_id')->nullable();
        $table->string('provider_message_ref')->nullable();
        $table->string('source');
        $table->text('sender')->nullable();
        $table->text('message_body')->nullable();
        $table->text('code')->nullable();
        $table->string('content_hash');
        $table->timestamp('received_at');
        $table->timestamp('retention_expires_at')->nullable();
        $table->timestamp('created_at')->useCurrent();
    });
});

it('encrypts and hides message content and sender details', function () {
    $message = NumberMessage::query()->create([
        'number_activation_id' => 5,
        'source' => NumberMessageSource::Poll,
        'sender' => '+15551234567',
        'message_body' => 'Your code is 123456',
        'code' => '123456',
        'content_hash' => NumberMessage::contentHash('123456', 'Your code is 123456', null),
        'received_at' => now(),
    ]);

    $serialized = $message->toArray();

    expect($message->getRawOriginal('sender'))->not->toBe('+15551234567');
    expect($message->getRawOriginal('message_body'))->not->toBe('Your code is 123456');
    expect(array_key_exists('sender', $serialized))->toBeFalse();
    expect(array_key_exists('message_body', $serialized))->toBeFalse();
    expect(array_key_exists('code', $serialized))->toBeFalse();
    expect(array_key_exists('content_hash', $serialized))->toBeFalse();
});

it('rejects messages that do not belong to exactly one activation or rental', function () {
    $message = new NumberMessage([
        'source' => NumberMessageSource::Poll,
        'content_hash' => str_repeat('a', 64),
        'received_at' => now(),
    ]);

    expect(fn () => $message->save())
        ->toThrow(LogicException::class, 'A number record must belong to exactly one activation or rental.');
});

it('rejects messages that reference both an activation and a rental', function () {
    $message = new NumberMessage([
        'number_activation_id' => 5,
        'number_rental_id' => 8,
        'source' => NumberMessageSource::Poll,
        'content_hash' => str_repeat('b', 64),
        'received_at' => now(),
    ]);

    expect(fn () => $message->save())
        ->toThrow(LogicException::class, 'A number record must belong to exactly one activation or rental.');
});
