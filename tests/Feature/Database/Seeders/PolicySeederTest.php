<?php

use App\Models\Policy;
use Database\Seeders\PolicySeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('updates the published policies without duplicating them when reseeded', function (): void {
    $this->seed(PolicySeeder::class);

    $terms = Policy::query()->where('slug', 'terms-of-service')->firstOrFail();
    $effectiveDate = $terms->effective_date->toDateString();
    $terms->update([
        'title' => 'An outdated title',
        'last_reviewed_at' => '2026-01-01',
    ]);

    $this->seed(PolicySeeder::class);

    $this->assertDatabaseCount('policies', 7);
    $this->assertDatabaseHas('policies', [
        'slug' => 'terms-of-service',
        'title' => 'Terms of Service',
        'is_published' => true,
        'acceptance_required_at_signup' => true,
    ]);

    expect(Policy::query()->where('slug', 'terms-of-service')->firstOrFail()->effective_date->toDateString())
        ->toBe($effectiveDate);

    expect(Policy::query()->where('slug', 'terms-of-service')->firstOrFail()->last_reviewed_at->toDateString())
        ->toBe('2026-01-01');

    expect(Policy::query()->where('slug', 'payments-currency-payouts')->value('content'))
        ->toContain('escrow, or custody service');
});

it('restores a soft-deleted policy instead of inserting a duplicate', function (): void {
    $this->seed(PolicySeeder::class);

    Policy::query()->where('slug', 'cookie-policy')->firstOrFail()->delete();

    $this->seed(PolicySeeder::class);

    $this->assertDatabaseCount('policies', 7);
    $this->assertDatabaseHas('policies', [
        'slug' => 'cookie-policy',
        'deleted_at' => null,
    ]);
});

it('creates valid policy identifiers when model events are disabled', function (): void {
    Model::withoutEvents(fn () => $this->seed(PolicySeeder::class));

    $this->assertDatabaseCount('policies', 7);

    expect(Policy::query()->where('slug', 'terms-of-service')->value('uuid'))
        ->toMatch('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i');
});
