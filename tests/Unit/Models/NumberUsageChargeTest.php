<?php

use App\Enums\NumberChargeStatus;
use App\Enums\NumberChargeType;
use App\Models\NumberUsageCharge;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Schema::dropIfExists('number_usage_charges');

    Schema::create('number_usage_charges', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('number_activation_id')->nullable();
        $table->unsignedBigInteger('number_rental_id')->nullable();
        $table->string('charge_type');
        $table->string('status')->default('pending');
        $table->decimal('amount', 18, 6);
        $table->string('currency');
        $table->unsignedBigInteger('wallet_transaction_id')->nullable();
        $table->string('idempotency_key')->unique();
        $table->string('reason')->nullable();
        $table->timestamp('posted_at')->nullable();
        $table->timestamp('reversed_at')->nullable();
        $table->timestamps();
    });
});

it('requires a wallet transaction before a number charge can be posted', function () {
    $charge = new NumberUsageCharge([
        'number_activation_id' => 17,
        'charge_type' => NumberChargeType::AdditionalSms,
        'status' => NumberChargeStatus::Posted,
        'amount' => '1.000000',
        'currency' => 'USD',
        'idempotency_key' => 'sms-charge-17',
    ]);

    expect(fn () => $charge->save())
        ->toThrow(LogicException::class, 'A posted number charge must reference its wallet transaction.');
});
