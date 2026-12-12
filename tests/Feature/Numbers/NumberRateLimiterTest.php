<?php

use App\Services\Numbers\NumberRateLimiter;

it('blocks a user after the per-minute limit', function () {
    config(['numbers.limits.per_minute_user' => 3, 'numbers.limits.per_minute_ip' => 100]);
    $limiter = app(NumberRateLimiter::class);

    foreach (range(1, 3) as $ignored) {
        expect($limiter->attempt('select', 9001, '203.0.113.5'))->toBeNull();
    }

    expect($limiter->attempt('select', 9001, '203.0.113.5'))->toBeInt()->toBeGreaterThan(0);
});

it('does not let one user exhaust another user', function () {
    config(['numbers.limits.per_minute_user' => 1, 'numbers.limits.per_minute_ip' => 100]);
    $limiter = app(NumberRateLimiter::class);

    expect($limiter->attempt('open', 9101, '203.0.113.6'))->toBeNull()
        ->and($limiter->attempt('open', 9101, '203.0.113.6'))->toBeInt()
        ->and($limiter->attempt('open', 9102, '203.0.113.6'))->toBeNull();
});

it('limits a single IP across many accounts', function () {
    config(['numbers.limits.per_minute_user' => 100, 'numbers.limits.per_minute_ip' => 2]);
    $limiter = app(NumberRateLimiter::class);

    expect($limiter->attempt('select', 9201, '203.0.113.7'))->toBeNull()
        ->and($limiter->attempt('select', 9202, '203.0.113.7'))->toBeNull()
        ->and($limiter->attempt('select', 9203, '203.0.113.7'))->toBeInt();
});