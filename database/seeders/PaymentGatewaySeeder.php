<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use App\Models\Provider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates gateways from config('deposits.catalog'), all INACTIVE. It never changes a row that already exists,
 * so admin edits are safe. Gateways without an adapter ('ready' => false) are placeholders with no provider
 * linked: they cannot be offered to customers until an adapter is built and the row is connected.
 * Logos: put official brand files in public/images/gateways/{slug}.svg (download them from each brand kit).
 */
class PaymentGatewaySeeder extends Seeder
{
    public function run(): void
    {
        foreach ((array) config('deposits.catalog', []) as $g) {
            $ready = (bool) ($g['ready'] ?? false);
            $providerId = null;
            $accountId = null;

            if ($ready) {
                $provider = Provider::query()->firstOrCreate(['slug' => $g['slug']], [
                    'name' => $g['name'], 'website_url' => $g['website'] ?? null, 'docs_url' => $g['docs'] ?? null,
                    'health_status' => 'unknown', 'is_enabled' => false, 'in_maintenance' => false,
                    'notes' => 'Disabled until the account, resale terms and API access are verified.',
                ]);
                $providerId = $provider->getKey();
                $accountId = $this->account($providerId, (array) ($g['credentials'] ?? []), (string) ($g['webhook_ref'] ?? ''));
            }

            $gateway = PaymentGateway::query()->firstOrCreate(['slug' => $g['slug']], [
                'provider_id' => $providerId,
                'provider_account_id' => $accountId,
                'name' => $g['name'], 'driver' => $g['driver'], 'type' => $g['type'], 'mode' => 'sandbox',
                'supports_deposits' => true, 'supports_withdrawals' => false, 'supports_refunds' => false,
                'supports_partial_refunds' => false, 'supports_webhooks' => (bool) ($g['supports_webhooks'] ?? true),
                'supported_currencies' => $g['currencies'] ?? [],
                'requires_proof' => (bool) ($g['requires_proof'] ?? $g['type'] === 'bank_transfer'),
                'deposit_needs_approval' => (bool) ($g['deposit_needs_approval'] ?? $g['type'] === 'bank_transfer'),
                'withdrawal_needs_approval' => true,
                'config' => [
                    // Fee added ON TOP of the deposit. 0 means the platform absorbs the gateway's fees.
                    'fee' => ['percent' => '0', 'fixed' => '0', 'cap' => null],
                    'processing_time' => $ready ? __('Instant') : null,
                    // Per currency, all optional:
                    // 'limits' => ['NGN' => ['min' => '1000', 'max' => '2000000', 'daily' => '5000000']],
                    // 'quick' => ['NGN' => ['2000', '5000', '10000', '25000', '50000']],
                ],
                'logo' => 'images/gateways/'.$g['slug'].'.svg',
                'description' => __($g['description'] ?? ''),
                'instructions' => $ready && $g['type'] !== 'bank_transfer'
                    ? __('You will be taken to :name\'s secure page to pay. Your wallet is credited only after :name confirms the payment to us.', ['name' => $g['name']])
                    : ($g['instructions'] ?? null),
                'is_active' => false,
                'sort_order' => (int) ($g['sort'] ?? 100),
            ]);

            if ($ready) {
                $missingLinks = [];

                if ($gateway->provider_id === null) {
                    $missingLinks['provider_id'] = $providerId;
                }

                if ($gateway->provider_account_id === null) {
                    $missingLinks['provider_account_id'] = $accountId;
                }

                if ($missingLinks !== []) {
                    $gateway->forceFill($missingLinks)->save();
                }
            }
        }

        $this->command?->info('Payment gateways seeded (all inactive). Next: set deposit limits, then php artisan deposits:check paystack');
    }

    /** provider_accounts columns are not known here, so only columns that exist are written. */
    private function account(int $providerId, array $credentials, string $webhookRef): ?int
    {
        $existing = DB::table('provider_accounts')->where('provider_id', $providerId)->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $columns = array_flip(Schema::getColumnListing('provider_accounts'));
        $values = [
            'provider_id' => $providerId,
            'name' => 'Sandbox account', 'label' => 'Sandbox account',
            'environment' => 'sandbox',
            'credential_refs' => json_encode($credentials, JSON_THROW_ON_ERROR),
            'webhook_secret_ref' => $webhookRef,
            'created_at' => now(), 'updated_at' => now(),
        ];

        return (int) DB::table('provider_accounts')->insertGetId(array_intersect_key($values, $columns));
    }
}