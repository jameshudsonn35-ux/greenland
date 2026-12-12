<?php

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\LedgerWalletReader;
use App\Services\Wallet\WalletLedgerPostingService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createBusinessWalletSeller(): User
{
    $seller = User::factory()->create(['display_currency' => 'USD']);
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();

    SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => $price->amount,
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => $plan->version,
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Wallet Test Store',
        'slug' => 'wallet-test-'.$seller->getKey(),
    ]);

    return $seller;
}

function postBusinessWalletSale(User $seller, string $amount, string $description): void
{
    DB::transaction(function () use ($seller, $amount, $description): void {
        $ledger = app(WalletLedgerPostingService::class);
        $holdAccount = $ledger->systemAccount(WalletAccountType::OrderHold, 'USD');
        $holdAccount->forceFill(['allow_negative' => true])->save();
        $sellerAccount = $ledger->userAccount($seller, WalletAccountType::UserAvailable, 'USD', create: true);

        $ledger->post(
            idempotencyKey: 'business-wallet-test-sale:'.Str::uuid(),
            kind: WalletEntryKind::Sale,
            currency: 'USD',
            gross: $amount,
            fee: '0',
            net: $amount,
            user: $seller,
            reference: $seller,
            description: $description,
            lines: [
                ['account_id' => (int) $holdAccount->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $sellerAccount->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

it('shows the signed-in seller wallet activity in the business workspace', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessWalletSeller();
    $otherSeller = User::factory()->create(['display_currency' => 'USD']);
    postBusinessWalletSale($seller, '42.50', 'Marketplace sale GL-WALLET-5001');
    postBusinessWalletSale($otherSeller, '91.00', 'Private seller sale GL-WALLET-5002');
    $this->app->bind(WalletReader::class, LedgerWalletReader::class);

    $this->actingAs($seller)
        ->get(route('seller.wallet'))
        ->assertOk()
        ->assertSeeText('Business wallet')
        ->assertSeeText('$42.50')
        ->assertSeeText('Marketplace sale GL-WALLET-5001')
        ->assertDontSeeText('Private seller sale GL-WALLET-5002');
});

it('redirects users without an active business account to onboarding', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('seller.wallet'))
        ->assertRedirect(route('seller.onboarding'));
});
