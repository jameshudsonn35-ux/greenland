<?php

namespace Database\Seeders;

use App\Support\P2p\CryptoIconStore;
use App\Support\P2p\P2pAmount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Real crypto reference data with logos. Idempotent and non-destructive:
 * existing catalog settings are preserved while missing reference details are completed.
 * Local/testing activates verified pairs. Production seeds everything inactive.
 */
class P2pCryptoSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private array $columns = [];

    public function run(): void
    {
        $data = require database_path('seeders/data/p2p-crypto.php');
        $icons = new CryptoIconStore;
        $activate = app()->environment(['local', 'testing']);
        $now = now();
        $usd = DB::table('currencies')->where('code', 'USD')->exists() ? 'USD' : null;
        $placeholders = [];
        $networkIds = [];
        $assetIds = [];
        $inactive = [];
        $pairsMade = 0;
        $pairsUpdated = 0;

        foreach ($data['networks'] as $n) {
            $icon = $icons->ensure('networks', $n['icon'], $n['code'], $n['color']);
            $icon['real'] || $placeholders[] = 'network '.$n['code'];

            $networkIds[$n['code']] = $this->insertOrFillLogo('p2p_networks', ['code' => $n['code']], [
                'name' => $n['name'], 'native_token' => $n['native'], 'address_pattern' => $n['address'],
                'tx_pattern' => $n['tx'], 'explorer_tx_url' => $n['explorer'], 'is_active' => $activate, 'sort_order' => $n['sort'],
            ], $this->media($n['name'], $icon['path'], $n['color']));
        }

        foreach ($data['assets'] as $a) {
            $icon = $icons->ensure('assets', $a['icon'], $a['symbol'], $a['color']);
            $icon['real'] || $placeholders[] = 'asset '.$a['symbol'];

            $assetIds[$a['symbol']] = $this->insertOrFillLogo('p2p_assets', ['symbol' => $a['symbol']], [
                'name' => $a['name'],
                'type' => $this->enumValue('App\Enums\P2pAssetType', $a['stable'] ? ['stablecoin', 'stable'] : ['coin'], 'coin'),
                'decimals' => $a['decimals'], 'min_qty' => $a['min'], 'max_qty' => $a['max'],
                'risk' => $this->enumValue('App\Enums\P2pAssetRisk', $a['stable'] ? ['low'] : ['medium'], 'low'),
                'peg_currency' => $a['stable'] ? $usd : null,
                'reference_usd' => $a['stable'] ? '1.00000000' : null,
                'reference_updated_at' => $a['stable'] ? $now : null,
                'is_active' => $activate, 'sort_order' => $a['sort'],
            ], $this->media($a['name'], $icon['path'], $a['color']));
        }

        foreach ($data['pairs'] as [$symbol, $code, $contract, $confirmations, $min, $label, $verified]) {
            $assetId = $assetIds[$symbol] ?? null;
            $networkId = $networkIds[$code] ?? null;

            if (! $assetId || ! $networkId) {
                $this->command?->warn("Skipped {$symbol}/{$code}: asset or network missing.");

                continue;
            }

            $pairValues = [
                'p2p_asset_id' => $assetId,
                'p2p_network_id' => $networkId,
                'label' => $label,
                'contract_address' => $contract,
                'min_confirmations' => $confirmations,
                'min_amount' => $min,
                'fee_note' => 'The merchant pays the network fee.',
            ];
            $existingPair = DB::table('p2p_asset_networks')
                ->where('p2p_asset_id', $assetId)
                ->where('p2p_network_id', $networkId)
                ->first();

            if ($existingPair !== null) {
                $missingValues = [];

                foreach (['label', 'contract_address', 'fee_note'] as $column) {
                    if (blank($existingPair->{$column} ?? null) && filled($pairValues[$column])) {
                        $missingValues[$column] = $pairValues[$column];
                    }
                }

                if (P2pAmount::decimal((string) ($existingPair->min_amount ?? '0'))->isZero()) {
                    $missingValues['min_amount'] = $min;
                }

                if ($missingValues !== []) {
                    DB::table('p2p_asset_networks')
                        ->where('id', $existingPair->id)
                        ->update($this->only('p2p_asset_networks', $missingValues + ['updated_at' => $now]));
                    $pairsUpdated++;
                }

                continue;
            }

            DB::table('p2p_asset_networks')->insert($this->only('p2p_asset_networks', $pairValues + [
                'is_active' => $activate && $verified, 'created_at' => $now, 'updated_at' => $now,
            ]));
            $pairsMade++;
            $verified || $inactive[] = "{$symbol}/{$code}";
        }

        $this->command?->info(count($data['assets']).' assets, '.count($data['networks'])." networks, {$pairsMade} new pairs, {$pairsUpdated} completed pairs.");

        if ($inactive !== []) {
            $this->command?->warn('Inactive until you verify the contract on the issuer page: '.implode(', ', $inactive));
        }

        if ($placeholders !== []) {
            $this->command?->warn('Placeholder logos (no real icon file found): '.implode(', ', $placeholders));
        }

        if (! $activate) {
            $this->command?->warn('Production: everything was seeded inactive. Enable assets, networks and pairs in admin after review.');
        }
    }

    /** @return array<string, mixed> */
    private function media(string $name, string $path, string $color): array
    {
        return ['media_type' => 'image', 'image' => $path, 'image_alt' => $name.' logo', 'icon' => null, 'glyph' => null, 'color' => $color];
    }

    /**
     * @param  array<string, mixed>  $key
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $media
     */
    private function insertOrFillLogo(string $table, array $key, array $values, array $media): int
    {
        $existing = DB::table($table)->where($key)->first();

        if ($existing === null) {
            return (int) DB::table($table)->insertGetId(
                $this->only($table, $key + $values + $media + ['created_at' => now(), 'updated_at' => now()])
            );
        }

        if (blank($existing->image ?? null)) {
            $logo = [
                'media_type' => 'image',
                'image' => $media['image'],
            ];

            if (blank($existing->image_alt ?? null)) {
                $logo['image_alt'] = $media['image_alt'];
            }

            if (blank($existing->color ?? null)) {
                $logo['color'] = $media['color'];
            }

            $logo = $this->only($table, $logo);

            if ($logo !== []) {
                DB::table($table)->where('id', $existing->id)->update(
                    $logo + $this->only($table, ['updated_at' => now()])
                );
            }
        }

        return (int) $existing->id;
    }

    /** Drops keys for columns your schema does not have, so small schema differences do not break seeding. */
    private function only(string $table, array $row): array
    {
        $this->columns[$table] ??= Schema::getColumnListing($table);

        return array_intersect_key($row, array_flip($this->columns[$table]));
    }

    /** @param list<string> $candidates */
    private function enumValue(string $enum, array $candidates, string $fallback): string
    {
        if (enum_exists($enum) && method_exists($enum, 'tryFrom')) {
            foreach ($candidates as $value) {
                if ($enum::tryFrom($value) !== null) {
                    return $value;
                }
            }
        }

        return $fallback;
    }
}
