<?php

use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Models\Admin;
use App\Models\Deposit;
use App\Models\FxProvider;
use App\Models\FxRateSnapshot;
use App\Models\PaymentGateway;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Notifications\DepositNotification;
use App\Services\Deposits\Data\PaymentOutcome;
use App\Services\Deposits\Data\VerifiedPayment;
use App\Services\Deposits\Data\InitRequest;
use App\Services\Deposits\DepositException;
use App\Services\Deposits\DepositFxQuoteService;
use App\Services\Deposits\DepositGatewayManager;
use App\Services\Deposits\DepositQuoter;
use App\Services\Deposits\DepositService;
use App\Services\Deposits\DepositSettlement;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function pageFxSnapshot(string $rate = '1500'): FxRateSnapshot
{
    $provider = FxProvider::query()->create([
        'slug' => 'test-fx-'.Str::lower(Str::random(8)),
        'name' => 'Test FX',
        'is_active' => true,
        'priority' => 1,
    ]);

    return FxRateSnapshot::query()->create([
        'fx_provider_id' => $provider->getKey(),
        'base_currency' => 'USD',
        'quote_currency' => 'NGN',
        'rate' => $rate,
        'provider_observed_at' => now(),
        'fetched_at' => now(),
        'source_label' => 'Test FX',
        'is_stale' => false,
        'quality_status' => 'ok',
    ]);
}

function pageFxQuote(User $user, string $amount): string
{
    $quote = app(DepositQuoter::class)->quote($user, pageGatewayId(), 'NGN', $amount);

    return app(DepositFxQuoteService::class)->create($user, $quote)->quote_uuid;
}

function pageGatewayId(): int
{
    return (int) PaymentGateway::query()->where('slug', 'paystack')->value('id');
}

function pageDeposit(User $user, string $amount = '5000'): Deposit
{
    pageFxSnapshot();

    return app(DepositService::class)->start(
        $user,
        pageGatewayId(),
        'NGN',
        $amount,
        (string) Str::uuid(),
        '203.0.113.5',
        pageFxQuote($user, $amount),
    );
}

function pageManualDeposit(User $user): Deposit
{
    $gateway = PaymentGateway::query()->where('slug', 'bank-transfer')->firstOrFail();
    $gateway->forceFill([
        'requires_proof' => true,
        'deposit_needs_approval' => true,
        'instructions' => 'Transfer to the bank details provided by support.',
    ])->save();

    $deposit = pageDeposit($user);
    $deposit->forceFill([
        'provider_id' => $gateway->provider_id,
        'payment_gateway_id' => $gateway->getKey(),
        'metadata' => array_merge((array) $deposit->metadata, ['driver' => 'manual']),
    ])->save();

    return $deposit->refresh();
}

function pageBraintreeDeposit(User $user): Deposit
{
    $gateway = PaymentGateway::query()->where('slug', 'braintree')->firstOrFail();
    $gateway->forceFill([
        'config' => array_replace_recursive((array) $gateway->config, [
            'merchant_accounts' => ['NGN' => 'greenland_ngn'],
        ]),
    ])->save();

    $deposit = pageDeposit($user);
    $deposit->forceFill([
        'provider_id' => $gateway->provider_id,
        'payment_gateway_id' => $gateway->getKey(),
        'metadata' => array_merge((array) $deposit->metadata, ['driver' => 'braintree', 'checkout_url' => '']),
    ])->save();

    return $deposit->refresh();
}

beforeEach(function () {
    $this->seed(CurrencySeeder::class);
    $this->seed(SettingSeeder::class);
    $this->seed(PaymentGatewaySeeder::class);

    $updated = DB::table('currency_settings')->where('currency_code', 'NGN')->update([
        'enabled_for_deposit' => true, 'in_maintenance' => false, 'minimum_deposit' => '100', 'maximum_deposit' => '1000000',
    ]);

    if (! DB::table('currencies')->where('code', 'NGN')->exists() || $updated === 0) {
        $this->markTestSkipped('NGN or its currency settings are missing from your seeders.');
    }

    Setting::query()->where('key', 'deposits.enabled')->update(['value' => SettingType::Boolean->serialize(true)]);
    Setting::flush();
    Provider::query()->where('slug', 'paystack')->update(['is_enabled' => true]);
    PaymentGateway::query()->where('slug', 'paystack')->update(['is_active' => true]);
    config()->set('services_secrets.PAYSTACK_SECRET_KEY', 'sk_test_secret');

    Http::fake([
        'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123']]),
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => false], 404),
    ]);
});

it('sends guests to log in', function () {
    $this->get(route('wallet.deposit.index'))->assertRedirect();
    $this->get(route('wallet.deposit.history'))->assertRedirect();
});

it('shows the deposit page with the available payment method', function () {
    $this->actingAs(User::factory()->create())->get(route('wallet.deposit.index'))
        ->assertOk()->assertSee('Add funds')->assertSee('Paystack');
});

it('shows a paused state when deposits are switched off', function () {
    Setting::query()->where('key', 'deposits.enabled')->update(['value' => SettingType::Boolean->serialize(false)]);
    Setting::flush();

    $this->actingAs(User::factory()->create())->get(route('wallet.deposit.index'))->assertOk()->assertSee('Deposits are paused');
});

it('quotes the exact amount with no fee', function () {
    pageFxSnapshot();

    $this->actingAs(User::factory()->create())
        ->postJson(route('wallet.deposit.quote'), ['gateway_id' => pageGatewayId(), 'currency' => 'NGN', 'amount' => '5000'])
        ->assertOk()
        ->assertJsonPath('quote.credit', '$3.33')
        ->assertJsonPath('quote.credit_currency', 'USD')
        ->assertJsonPath('quote.fee_is_zero', true)
        ->assertJsonStructure(['quote' => ['credit', 'fee', 'total', 'fx_quote_uuid', 'exchange_rate']]);
});

it('refuses a converted deposit quote when there is no current FX rate', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('wallet.deposit.quote'), ['gateway_id' => pageGatewayId(), 'currency' => 'NGN', 'amount' => '5000'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Currency conversion is temporarily unavailable. Please try again later.');
});

it('refuses an amount below the minimum or with too many decimals', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson(route('wallet.deposit.quote'), ['gateway_id' => pageGatewayId(), 'currency' => 'NGN', 'amount' => '50'])
        ->assertStatus(422)->assertJsonStructure(['message']);
    $this->actingAs($user)->postJson(route('wallet.deposit.quote'), ['gateway_id' => pageGatewayId(), 'currency' => 'NGN', 'amount' => '100.555'])
        ->assertStatus(422);
});

it('starts a deposit and returns the gateway checkout address', function () {
    $user = User::factory()->create();
    pageFxSnapshot();
    $fxQuoteUuid = pageFxQuote($user, '5000');

    $this->actingAs($user)->postJson(route('wallet.deposit.store'), [
        'gateway_id' => pageGatewayId(), 'currency' => 'NGN', 'amount' => '5000',
        'client_key' => (string) Str::uuid(), 'fx_quote_uuid' => $fxQuoteUuid,
    ])->assertOk()->assertJsonPath('redirect', 'https://checkout.paystack.com/abc123')->assertJsonPath('status', 'awaiting_payment');

    expect(Deposit::query()->where('user_id', $user->getKey())->count())->toBe(1);
});

it('credits the locked USD amount after confirming a foreign-currency deposit', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $snapshot = pageFxSnapshot('1500');
    $deposit = app(DepositService::class)->start(
        $owner,
        pageGatewayId(),
        'NGN',
        '5000',
        (string) Str::uuid(),
        '203.0.113.5',
        pageFxQuote($owner, '5000'),
    );

    $snapshot->forceFill(['rate' => '2000', 'provider_observed_at' => now()->addSecond(), 'fetched_at' => now()->addSecond()])->save();

    $confirmed = app(DepositSettlement::class)->apply(
        $deposit,
        new VerifiedPayment(
            PaymentOutcome::Success,
            (string) $deposit->provider_reference,
            '5000.00',
            'NGN',
            'test-transaction',
            'success',
        ),
        'webhook',
    );
    $notification = $owner->notifications()->where('type', DepositNotification::class)->firstOrFail();
    $usdWallet = WalletAccount::query()
        ->where('owner_type', $owner->getMorphClass())
        ->where('owner_id', $owner->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->firstOrFail();

    expect($confirmed->status)->toBe('confirmed')
        ->and($usdWallet->ledger_balance)->toBe('3.33000000')
        ->and($notification->data['event'])->toBe('confirmed')
        ->and(WalletAccount::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', $owner->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)
            ->where('currency_code', 'NGN')
            ->exists())->toBeFalse();
});

it('stores an in-app notification when a deposit payment fails', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $deposit = pageDeposit($owner);
    $failed = app(DepositSettlement::class)->apply(
        $deposit,
        new VerifiedPayment(
            PaymentOutcome::Failed,
            (string) $deposit->provider_reference,
            null,
            null,
            null,
            'failed',
        ),
        'webhook',
    );
    $notification = $owner->notifications()->where('type', DepositNotification::class)->firstOrFail();

    expect($failed->status)->toBe('failed')
        ->and($notification->data['event'])->toBe('failed');
});

it('stores an in-app notification when gateway checkout initialization fails', function () {
    Queue::fake();

    $owner = User::factory()->create();
    pageFxSnapshot();
    $fxQuoteUuid = pageFxQuote($owner, '5000');
    Http::swap(new Factory);
    Http::fake([
        'api.paystack.co/transaction/initialize' => Http::response(['status' => false], 400),
    ]);

    expect(fn () => app(DepositService::class)->start(
        $owner,
        pageGatewayId(),
        'NGN',
        '5000',
        (string) Str::uuid(),
        '203.0.113.5',
        $fxQuoteUuid,
    ))->toThrow(DepositException::class);

    $deposit = Deposit::query()->where('user_id', $owner->getKey())->firstOrFail();
    $notification = $owner->notifications()->where('type', DepositNotification::class)->firstOrFail();

    expect($deposit->status)->toBe('failed')
        ->and($notification->data['event'])->toBe('failed');
});

it('stores an in-app notification when a deposit is refunded', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $deposit = pageDeposit($owner);
    $deposit->forceFill(['status' => 'refunded'])->save();
    $notification = $owner->notifications()->where('type', DepositNotification::class)->firstOrFail();

    expect($notification->data['event'])->toBe('refunded')
        ->and($notification->data['title'])->toBe('Deposit refunded');
});

it('shows a deposit only to its owner', function () {
    $owner = User::factory()->create();
    $deposit = pageDeposit($owner);

    $this->actingAs($owner)->get(route('wallet.deposit.show', ['deposit' => $deposit->uuid]))
        ->assertOk()->assertSee($deposit->provider_reference);
    $this->actingAs(User::factory()->create())->get(route('wallet.deposit.show', ['deposit' => $deposit->uuid]))->assertNotFound();
    $this->actingAs(User::factory()->create())->getJson(route('wallet.deposit.status', ['deposit' => $deposit->uuid]))->assertNotFound();
});

it('accepts private transfer proof only from the deposit owner', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $deposit = pageManualDeposit($owner);
    $proof = UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\nproof\n%%EOF");

    $this->actingAs(User::factory()->create())
        ->post(route('wallet.deposit.manual-proof', ['deposit' => $deposit->uuid]), ['proof' => $proof])
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('wallet.deposit.manual-proof', ['deposit' => $deposit->uuid]), [
            'proof' => UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\nproof\n%%EOF"),
        ])
        ->assertRedirect(route('wallet.deposit.show', ['deposit' => $deposit->uuid]));

    $updated = $deposit->fresh();
    $path = data_get($updated->metadata, 'manual_transfer.proof_path');

    expect($updated->status)->toBe('under_review')
        ->and($path)->toStartWith('deposit-proofs/'.$deposit->uuid.'/')
        ->and(Storage::disk('local')->exists($path))->toBeTrue()
        ->and(data_get($updated->metadata, 'manual_transfer.proof_sha256'))->toHaveLength(64);

    $this->actingAs($owner)
        ->get(route('wallet.deposit.show', ['deposit' => $deposit->uuid]))
        ->assertOk()
        ->assertSee('Bank transfer instructions')
        ->assertSee('Your transfer proof has been received and is awaiting review.');
});

it('renders Braintree Hosted Fields when a client token is available', function () {
    config()->set('services_secrets.BRAINTREE_SANDBOX_PUBLIC_KEY', 'public-key');
    config()->set('services_secrets.BRAINTREE_SANDBOX_PRIVATE_KEY', 'private-key');

    $owner = User::factory()->create();
    $deposit = pageBraintreeDeposit($owner);

    Http::fake(function ($request) {
        $query = (string) data_get($request->data(), 'query');

        if (str_contains($query, 'CreateClientToken')) {
            return Http::response(['data' => [
                'createClientToken' => ['clientToken' => 'hosted-fields-client-token'],
            ]]);
        }

        return Http::response(['data' => ['transactions' => ['edges' => []]]]);
    });

    $this->actingAs($owner)
        ->get(route('wallet.deposit.show', ['deposit' => $deposit->uuid]))
        ->assertOk()
        ->assertSee('braintree-card-number')
        ->assertSee('hosted-fields-client-token')
        ->assertSee('hosted-fields.min.js');
});

it('creates an Adyen hosted payment link for the deposit reference', function () {
    config()->set('services_secrets.ADYEN_SANDBOX_API_KEY', 'adyen-test-key');
    config()->set('services_secrets.ADYEN_SANDBOX_MERCHANT_ACCOUNT', 'GreenlandSandbox');
    config()->set('services_secrets.ADYEN_SANDBOX_WEBHOOK_HMAC_KEY', 'adyen-webhook-secret');
    config()->set('deposits.base_urls.adyen.sandbox', 'https://checkout-test.adyen.com/v71');
    $gateway = PaymentGateway::query()->where('slug', 'adyen')->firstOrFail()->load('providerAccount');

    Http::fake([
        'checkout-test.adyen.com/v71/paymentLinks' => Http::response([
            'id' => 'plink_test',
            'url' => 'https://checkoutshopper-test.adyen.com/checkout/paymentLink',
        ]),
    ]);

    $adapter = app(DepositGatewayManager::class)->adapter($gateway);
    $adapter->assertReady();
    $result = $adapter->initialize(new InitRequest(
        reference: 'GLD-ADYEN-REFERENCE',
        amount: '5000.00',
        minor: '500000',
        decimals: 2,
        currency: 'NGN',
        email: 'payer@example.test',
        name: 'Test Payer',
        callbackUrl: 'https://greenland.example.test/deposits/return',
        description: 'Wallet deposit',
        depositUuid: (string) Str::uuid(),
    ));

    Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/paymentLinks')
        && data_get($request->data(), 'reference') === 'GLD-ADYEN-REFERENCE');
    expect($result->providerTxId)->toBe('plink_test')
        ->and($result->checkoutUrl)->toBe('https://checkoutshopper-test.adyen.com/checkout/paymentLink');
});

it('credits a manual transfer after the reviewer approves its proof', function () {
    Queue::fake();
    Storage::fake('local');

    $owner = User::factory()->create();
    $deposit = pageManualDeposit($owner);
    $proofPath = 'deposit-proofs/'.$deposit->uuid.'/receipt.pdf';
    Storage::disk('local')->put($proofPath, 'private transfer proof');
    $metadata = (array) $deposit->metadata;
    $metadata['manual_transfer'] = [
        'proof_path' => $proofPath,
        'proof_extension' => 'pdf',
        'proof_sha256' => hash('sha256', 'private transfer proof'),
    ];
    $deposit->forceFill(['status' => 'under_review', 'metadata' => $metadata])->save();
    $admin = Admin::query()->create([
        'name' => 'Finance reviewer',
        'email' => 'finance-reviewer@example.test',
        'password' => 'password',
    ]);

    $confirmed = app(DepositSettlement::class)->approveManual($admin, (int) $deposit->getKey(), 'Transfer verified.');

    $usdWallet = WalletAccount::query()
        ->where('owner_type', $owner->getMorphClass())
        ->where('owner_id', $owner->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->firstOrFail();

    expect($confirmed->status)->toBe('confirmed')
        ->and(data_get($confirmed->metadata, 'manual_review.decision'))->toBe('approved')
        ->and(data_get($confirmed->metadata, 'manual_review.reviewed_by'))->toBe($admin->getKey())
        ->and($usdWallet->ledger_balance)->toBe('3.33000000');
});

it('marks a manual transfer failed when the reviewer rejects its proof', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $deposit = pageManualDeposit($owner);
    $proofPath = 'deposit-proofs/'.$deposit->uuid.'/receipt.pdf';
    Storage::disk('local')->put($proofPath, 'private transfer proof');
    $metadata = (array) $deposit->metadata;
    $metadata['manual_transfer'] = ['proof_path' => $proofPath];
    $deposit->forceFill(['status' => 'under_review', 'metadata' => $metadata])->save();
    $admin = Admin::query()->create([
        'name' => 'Finance reviewer',
        'email' => 'finance-reviewer@example.test',
        'password' => 'password',
    ]);

    $rejected = app(DepositSettlement::class)->rejectManual($admin, (int) $deposit->getKey(), 'No matching bank transfer.');

    expect($rejected->status)->toBe('failed')
        ->and($rejected->failure_code)->toBe('manual_transfer_rejected')
        ->and(data_get($rejected->metadata, 'manual_review.decision'))->toBe('rejected');
});

it('verifies a Braintree card charge before crediting the locked wallet amount', function () {
    Queue::fake();
    config()->set('services_secrets.BRAINTREE_SANDBOX_PUBLIC_KEY', 'public-key');
    config()->set('services_secrets.BRAINTREE_SANDBOX_PRIVATE_KEY', 'private-key');

    $owner = User::factory()->create();
    $deposit = pageBraintreeDeposit($owner);
    $transactionId = 'gid://braintree/Transaction/test-transaction';

    Http::fake(function ($request) use ($deposit, $transactionId) {
        $query = (string) data_get($request->data(), 'query');

        if (str_contains($query, 'ChargePaymentMethod')) {
            return Http::response(['data' => [
                'chargePaymentMethod' => [
                    'transaction' => ['id' => $transactionId, 'status' => 'SUBMITTED_FOR_SETTLEMENT'],
                ],
            ]]);
        }

        if (str_contains($query, 'GetTransaction')) {
            return Http::response(['data' => [
                'node' => [
                    'id' => $transactionId,
                    'orderId' => $deposit->provider_reference,
                    'status' => 'SUBMITTED_FOR_SETTLEMENT',
                    'amount' => ['value' => '5000.00', 'currencyCode' => 'NGN'],
                ],
            ]]);
        }

        return Http::response(['errors' => [['message' => 'Unexpected GraphQL operation.']]], 500);
    });

    $this->actingAs($owner)
        ->postJson(route('wallet.deposit.braintree.charge', ['deposit' => $deposit->uuid]), [
            'nonce' => 'fake-nonce-for-testing',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'confirmed');

    $usdWallet = WalletAccount::query()
        ->where('owner_type', $owner->getMorphClass())
        ->where('owner_id', $owner->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->firstOrFail();

    expect($usdWallet->ledger_balance)->toBe('3.33000000')
        ->and($deposit->fresh()->metadata['provider_tx_id'])->toBe($transactionId);
});

it('reports the status for the owner and lists deposits in the history', function () {
    $owner = User::factory()->create();
    $deposit = pageDeposit($owner);

    $this->actingAs($owner)->getJson(route('wallet.deposit.status', ['deposit' => $deposit->uuid]))
        ->assertOk()->assertJsonPath('status', 'awaiting_payment')->assertJsonPath('final', false);
    $this->actingAs($owner)->get(route('wallet.deposit.history'))->assertOk()->assertSee('$3.33');
    $this->actingAs($owner)->get(route('wallet.deposit.history', ['status' => 'completed']))->assertOk()->assertSee('No deposits here');
});
