<?php

use App\Models\Faq;
use Database\Seeders\FaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds published English FAQs without duplicating or resetting usage metrics', function (): void {
    $this->seed(FaqSeeder::class);

    $faq = Faq::query()
        ->where('question', 'Does the platform hold payments in escrow?')
        ->where('locale', 'en')
        ->firstOrFail();

    expect($faq->is_published)->toBeTrue()
        ->and($faq->is_featured)->toBeTrue()
        ->and($faq->category)->toBe('Payments and wallet');

    $faq->update([
        'views' => 12,
        'helpful_count' => 4,
    ]);

    $faqCount = Faq::query()->count();
    $this->seed(FaqSeeder::class);

    $this->assertDatabaseCount('faqs', $faqCount);

    expect($faq->fresh()->views)->toBe(12)
        ->and($faq->fresh()->helpful_count)->toBe(4);
});

it('renames legacy branded FAQ entries before refreshing seeded content', function (): void {
    $legacyFaq = Faq::query()->create([
        'category' => 'Getting started',
        'question' => 'What is Greenland?',
        'answer' => 'Greenland is the marketplace.',
        'locale' => 'en',
        'is_published' => true,
    ]);

    $this->seed(FaqSeeder::class);

    expect($legacyFaq->fresh()->question)->toBe('What is this marketplace?')
        ->and($legacyFaq->fresh()->answer)->not->toContain('Greenland');
});
