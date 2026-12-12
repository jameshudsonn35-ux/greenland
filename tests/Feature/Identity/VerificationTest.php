<?php

use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Livewire\Identity\Verification;
use App\Models\KycDocument;
use App\Models\KycLevel;
use App\Models\KycVerification;
use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Models\SellerPlanPrice;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\KycLevelSeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

function activateIdentityTestSellerSubscription(User $user): void
{
    app(CurrencySeeder::class)->run();
    app(SellerPlanSeeder::class)->run();

    $price = SellerPlanPrice::query()
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $plan = $price->plan;

    $user->sellerPlanSubscriptions()->create([
        'uuid' => (string) Str::uuid(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => $price->billing_cycle,
        'currency_code' => $price->currency_code,
        'amount' => $price->amount,
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => $plan->version,
    ]);
}

it('seeds the default verification requirements without enabling a provider', function (): void {
    $this->seed(KycLevelSeeder::class);

    $level = KycLevel::query()->where('level', 1)->firstOrFail();

    expect($level->requirements)->toBe(['identity_document', 'selfie'])
        ->and($level->provider)->toBe('toden')
        ->and($level->manual_fallback_enabled)->toBeTrue();

    $this->assertDatabaseCount('providers', 0);
});

it('renders document upload when no active provider is configured', function (): void {
    $user = User::factory()->create();
    KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
        'requirements' => ['identity_document', 'selfie'],
        'provider' => 'toden',
        'manual_fallback_enabled' => true,
    ]);

    $this->actingAs($user)
        ->get(route('settings.identity', ['scope' => 'personal']))
        ->assertOk()
        ->assertSeeText('Government-issued identity document')
        ->assertSeeText('Clear selfie')
        ->assertSeeText('Documents to submit');
});

it('links profile settings to personal and business verification', function (): void {
    $user = User::factory()->create();
    $user->sellerProfile()->create([
        'store_name' => 'North Star Store',
        'slug' => 'north-star-'.$user->getKey(),
    ]);
    activateIdentityTestSellerSubscription($user);
    $user->forceFill(['is_seller' => true])->save();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeText('Personal verification')
        ->assertSeeText('Business verification')
        ->assertSee(route('settings.identity', ['scope' => 'personal']), false)
        ->assertSee(route('merchant.kyc'), false);
});

it('stores personal uploads privately and creates a manual review', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
        'requirements' => ['identity_document', 'selfie'],
        'provider' => 'toden',
        'manual_fallback_enabled' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(Verification::class, ['scope' => 'personal'])
        ->set('uploads.identity_document', UploadedFile::fake()->image('identity.jpg'))
        ->set('uploads.selfie', UploadedFile::fake()->image('selfie.jpg'))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSeeText('Your documents have been submitted for review');

    $verification = KycVerification::query()->whereBelongsTo($user)->firstOrFail();
    $documents = KycDocument::query()->where('kyc_verification_id', $verification->getKey())->get();

    expect($verification->kyc_level_id)->toBe($level->getKey())
        ->and($verification->subject_type)->toBe(KycSubjectType::Individual)
        ->and($verification->provider)->toBe('manual')
        ->and($verification->status)->toBe(KycVerificationStatus::InReview)
        ->and($documents)->toHaveCount(2);

    foreach ($documents as $document) {
        expect($document->file_path)->toContain("kyc/{$user->getKey()}/individual/");
        Storage::disk('local')->assertExists($document->file_path);
    }

    $this->assertDatabaseHas('kyc_manual_reviews', [
        'kyc_verification_id' => $verification->getKey(),
        'status' => 'pending',
    ]);
});

it('rejects invalid document formats without creating a verification', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
        'requirements' => ['identity_document', 'selfie'],
        'provider' => 'toden',
        'manual_fallback_enabled' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(Verification::class, ['scope' => 'personal'])
        ->set('uploads.identity_document', UploadedFile::fake()->create('identity.txt', 10, 'text/plain'))
        ->set('uploads.selfie', UploadedFile::fake()->image('selfie.jpg'))
        ->call('submit')
        ->assertHasErrors(['uploads.identity_document'])
        ->assertSeeText('The uploads.identity document field must be a file of type: jpg, jpeg, png, pdf.');

    $this->assertDatabaseMissing('kyc_verifications', [
        'user_id' => $user->getKey(),
    ]);
});

it('keeps business verification separate from personal verification', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    activateIdentityTestSellerSubscription($user);
    $user->sellerProfile()->create([
        'store_name' => 'North Star Store',
        'slug' => 'north-star-'.$user->getKey(),
    ]);
    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
        'requirements' => ['identity_document', 'selfie'],
        'provider' => 'toden',
        'manual_fallback_enabled' => true,
    ]);
    KycVerification::query()->create([
        'reference' => Str::upper(Str::random(24)),
        'user_id' => $user->getKey(),
        'kyc_level_id' => $level->getKey(),
        'subject_type' => KycSubjectType::Individual,
        'provider' => 'manual',
        'status' => KycVerificationStatus::Approved,
    ]);

    expect($user->fresh()->hasCurrentKycVerification(KycSubjectType::Individual))->toBeTrue()
        ->and($user->fresh()->hasCurrentKycVerification(KycSubjectType::Business))->toBeFalse();

    $this->actingAs($user);

    Livewire::test(Verification::class, ['scope' => 'business'])
        ->assertSeeText('Not verified')
        ->set('uploads.identity_document', UploadedFile::fake()->image('business-owner-id.jpg'))
        ->set('uploads.selfie', UploadedFile::fake()->image('business-owner-selfie.jpg'))
        ->call('submit')
        ->assertHasNoErrors();

    $businessVerification = KycVerification::query()
        ->where('user_id', $user->getKey())
        ->where('subject_type', KycSubjectType::Business->value)
        ->firstOrFail();

    expect($businessVerification->status)->toBe(KycVerificationStatus::InReview)
        ->and($user->fresh()->hasCurrentKycVerification(KycSubjectType::Business))->toBeFalse()
        ->and($user->fresh()->latestKycVerification(KycSubjectType::Individual)->first()->status)
        ->toBe(KycVerificationStatus::Approved)
        ->and($user->fresh()->latestKycVerification(KycSubjectType::Business)->first()->status)
        ->toBe(KycVerificationStatus::InReview);
});

it('redirects users without a seller profile away from business verification', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('merchant.kyc'))
        ->assertRedirect(route('seller.onboarding'));
});

it('hides and denies business verification for users without an active seller plan', function (): void {
    $user = User::factory()->create();
    $user->sellerProfile()->create([
        'store_name' => 'North Star Store',
        'slug' => 'north-star-'.$user->getKey(),
    ]);
    $user->forceFill(['is_seller' => true])->save();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeText('Open business onboarding')
        ->assertDontSeeText('Business verification')
        ->assertDontSee(route('merchant.kyc'), false);

    $this->get(route('settings.identity', ['scope' => 'business']))
        ->assertNotFound();

    $this->get(route('merchant.kyc'))
        ->assertRedirect(route('seller.onboarding'));
});

it('does not offer document upload when an active provider is configured', function (): void {
    $user = User::factory()->create();
    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
        'requirements' => ['identity_document', 'selfie'],
        'provider' => 'toden',
        'manual_fallback_enabled' => true,
    ]);
    $provider = Provider::query()->create([
        'slug' => 'toden',
        'name' => 'Toden',
        'adapter_class' => KycLevel::class,
        'health_status' => 'healthy',
        'is_enabled' => true,
        'in_maintenance' => false,
        'commercial_approved_at' => now(),
    ]);
    $provider->accounts()->create([
        'environment' => 'sandbox',
        'credential_refs' => [],
        'status' => 'valid',
    ]);
    ProviderCapability::query()->create([
        'provider_id' => $provider->getKey(),
        'capability' => 'kyc',
        'country_code' => '*',
        'is_enabled' => true,
        'is_default' => true,
        'default_slot' => 'kyc:*',
    ]);

    expect($level->provider)->toBe('toden');

    $this->actingAs($user)
        ->get(route('settings.identity', ['scope' => 'personal']))
        ->assertOk()
        ->assertSeeText('Toden is active')
        ->assertDontSee('Government-issued identity document');
});

it('does not allow guests to open identity verification', function (): void {
    $this->get(route('settings.identity', ['scope' => 'personal']))
        ->assertRedirect(route('login'));
});
