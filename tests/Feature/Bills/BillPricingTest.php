<?php

use App\Enums\BillAmountType;
use App\Enums\BillPaymentType;
use App\Models\BillProduct;
use App\Models\Currency;
use App\Services\Bills\BillPricing;

it('quotes a bounded variable bill amount with exact fees', function (): void {
    Currency::query()->create([
        'code' => 'NGN',
        'name' => 'Nigerian Naira',
        'symbol' => '₦',
        'decimal_places' => 2,
        'is_active' => true,
    ]);

    $product = new BillProduct;
    $product->forceFill([
        'service' => BillPaymentType::Electricity,
        'amount_type' => BillAmountType::Variable,
        'currency_code' => 'NGN',
        'provider_cost_currency' => 'NGN',
        'minimum_amount' => '5.00',
        'maximum_amount' => '500.00',
        'provider_cost_rate' => '0.9',
        'markup_percent' => '5.00',
        'service_fee_fixed' => '2.00',
        'service_fee_percent' => '1.00',
    ]);

    $pricing = app(BillPricing::class);
    $quote = $pricing->quote($product, '100.00');

    expect($quote)->not->toBeNull()
        ->and($quote->amount)->toBe('100.00')
        ->and($quote->providerCost)->toBe('90.00')
        ->and($quote->feeAmount)->toBe('7.50')
        ->and($quote->total)->toBe('107.50')
        ->and($pricing->quote($product, '4.99'))->toBeNull()
        ->and($pricing->quote($product, '500.01'))->toBeNull();
});

it('refuses to quote a provider cost in a different currency', function (): void {
    Currency::query()->create([
        'code' => 'NGN',
        'name' => 'Nigerian Naira',
        'symbol' => '₦',
        'decimal_places' => 2,
        'is_active' => true,
    ]);

    $product = new BillProduct;
    $product->forceFill([
        'service' => BillPaymentType::CableTv,
        'amount_type' => BillAmountType::Fixed,
        'currency_code' => 'NGN',
        'provider_cost_currency' => 'USD',
        'fixed_amount' => '100.00',
        'provider_cost_fixed' => '85.00',
    ]);

    expect(app(BillPricing::class)->quote($product, null))->toBeNull();
});
